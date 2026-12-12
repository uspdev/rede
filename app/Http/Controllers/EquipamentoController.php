<?php

namespace App\Http\Controllers;

use App\Http\Requests\EquipamentoRequest;
use App\Models\Ap;
use App\Models\Equipamento;
use App\Models\Rede;
use App\Models\TipoEquipamento;
use App\Support\NetworkOps;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class EquipamentoController extends Controller
{
    /**
     * Busca com os filtros da listagem (também usada na exportação).
     */
    private function busca(Request $request)
    {
        $query = Equipamento::query()->with('rede', 'tipos', 'interfaces.rede');

        // administrador de rede só vê os equipamentos das redes dele
        if (!Gate::allows('admin')) {
            $query->whereIn('rede_id', auth()->user()->idsRedesAdministradas());
        }

        if (filled($request->search)) {
            $termo = '%' . $request->search . '%';
            $query->where(function ($q) use ($termo) {
                foreach (['macaddress', 'patrimonio', 'descricao', 'local', 'ip'] as $campo) {
                    $q->orWhere($campo, 'like', $termo);
                }
                // MAC/IP de uma interface adicional (ex.: Wi-Fi) também encontra o equipamento
                $q->orWhereHas('interfaces', fn ($i) => $i->where('macaddress', 'like', $termo)->orWhere('ip', 'like', $termo));
            });
        }
        // por padrão só os ativos; marcando "desativados", só os desativados
        $request->boolean('desativados') && Gate::allows('admin') ? $query->desativados() : $query->ativos();
        if (filled($request->rede_id)) {
            // na rede pela interface principal ou por uma adicional
            $query->where(fn ($q) => $q->where('rede_id', $request->rede_id)
                ->orWhereHas('interfaces', fn ($i) => $i->where('rede_id', $request->rede_id)));
        }
        if (filled($request->tipo_equipamento_id)) {
            $query->whereHas('tipos', fn ($q) => $q->whereKey($request->tipo_equipamento_id));
        }
        return $query;
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Equipamento::class);
        $redes = $this->redesPermitidas();
        $redeFiltro = filled($request->rede_id) ? $redes->firstWhere('id', (int) $request->rede_id) : null;

        // totais de equipamentos ativos com IP (só nas redes do usuário, se ele não for admin)
        $ativos = Equipamento::ativos()->when(!Gate::allows('admin'), fn ($q) => $q->whereIn('rede_id', $redes->pluck('id')));
        $totais = [
            'ativos' => (clone $ativos)->count(),
            'desativados' => Gate::allows('admin') ? Equipamento::desativados()->count() : null,
            'rede' => $redeFiltro,
            'naRede' => $redeFiltro ? (clone $ativos)->where('rede_id', $redeFiltro->id)->count() : null,
            'livres' => $redeFiltro ? max(0, NetworkOps::numberAvailableIPs($redeFiltro)) : null,
        ];

        return view('equipamentos.index', [
            'equipamentos' => $this->busca($request)->with('patchPanel.rack.telecomRoom', 'patchPanel.rack.predio', 'switchLigado.rack.predio', 'networkSwitch.rack.predio', 'rack.predio', 'ap.predio')
                ->orderByDesc('id')->paginate(20)->withQueryString(),
            'redes' => $redes,
            'tiposEquipamento' => TipoEquipamento::orderBy('nome')->get(),
            'totais' => $totais,
        ]);
    }

    /**
     * Tipo de vários equipamentos de uma vez (lista de equipamentos): os marcados na página
     * ou todos da busca. Define o tipo (cada equipamento tem um só) ou tira o tipo; a porta do
     * patch panel de cada um recebe o tipo de porta mapeado no tipo do equipamento.
     */
    public function tiposEmLote(Request $request)
    {
        Gate::authorize('viewAny', Equipamento::class);
        $dados = $request->validate([
            'tipo' => 'nullable|integer|exists:tipos_equipamento,id',
            'ids' => 'nullable|array',
            'ids.*' => 'integer',
            'todos' => 'nullable|boolean',
            'filtro' => 'nullable|array',
        ]);
        $novos = !empty($dados['tipo']) ? [(int) $dados['tipo']] : [];   // vazio = tirar o tipo

        $query = $request->boolean('todos')
            ? $this->busca(new Request($dados['filtro'] ?? []))
            : Equipamento::with('tipos')->whereIn('id', $dados['ids'] ?? []);
        $equipamentos = $query->get();
        if ($equipamentos->isEmpty()) {
            return back()->with('alert-danger', 'Marque pelo menos um equipamento.');
        }

        $alterados = $portas = $semPermissao = 0;
        DB::transaction(function () use ($equipamentos, $novos, &$alterados, &$portas, &$semPermissao) {
            foreach ($equipamentos as $e) {
                if (!Gate::allows('update', $e)) {
                    $semPermissao++;
                    continue;
                }
                $atuais = $e->tipos->pluck('id')->map(fn ($i) => (int) $i)->sort()->values()->all();
                if ($atuais === $novos) {
                    continue;
                }
                $e->sincronizarTipos($novos);
                $alterados++;
                if (\App\Support\Ligacao::aplicarTipoPorta($e) === 'aplicado') {
                    $portas++;
                }
            }
        });

        $msg = "Tipo alterado em {$alterados} de {$equipamentos->count()} equipamento(s).";
        if ($portas) $msg .= " {$portas} porta(s) de patch panel receberam o tipo de porta correspondente.";
        if ($semPermissao) $msg .= " {$semPermissao} sem permissão foram ignorados.";
        return back()->with('alert-success', $msg);
    }

    /** Exporta a busca atual em CSV (abre no Excel/LibreOffice) */
    public function exportar(Request $request)
    {
        Gate::authorize('viewAny', Equipamento::class);
        $equipamentos = $this->busca($request)->orderBy('id')->get();

        return response()->streamDownload(function () use ($equipamentos) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF"); // BOM: acentos certos no Excel
            fputcsv($saida, ['patrimonio', 'descricao', 'macaddress', 'local', 'ativo', 'ip', 'rede', 'tipos', 'outras interfaces'], ';');
            foreach ($equipamentos as $e) {
                fputcsv($saida, [
                    $e->patrimonio, $e->descricao, $e->macaddress, $e->local,
                    $e->ativo ? 'sim' : 'não', $e->ip, $e->rede?->nome,
                    $e->tipos->pluck('nome')->implode(', '),
                    // "Wi-Fi 00:11:22:33:44:55 10.0.0.5 (Rede X) | ..."
                    $e->interfaces->map(fn ($i) => trim("{$i->nome} {$i->macaddress} {$i->ip}" . ($i->rede ? " ({$i->rede->nome})" : '')))->implode(' | '),
                ], ';');
            }
            fclose($saida);
        }, 'equipamentos.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create()
    {
        Gate::authorize('create', Equipamento::class);
        return view('equipamentos.form', [
            'equipamento' => new Equipamento,
            'redes' => $this->redesPermitidas(),
            'tiposEquipamento' => TipoEquipamento::orderBy('nome')->get(),
            'ligacao' => $this->dadosLigacao(new Equipamento),
            'modelosSwitch' => \App\Models\ModeloSwitch::with('redes')->orderBy('fabricante')->orderBy('nome')->get(),
            'tiposAp' => \App\Models\TipoAp::with('redes')->orderBy('fabricante')->orderBy('nome')->get(),
            'predios' => \App\Models\Predio::orderBy('nome')->get(['id', 'nome']),
            'plantasAp' => \App\Models\Planta::empilhar(\App\Models\Planta::get(['id', 'name', 'predio_id'])),
        ]);
    }

    public function store(EquipamentoRequest $request)
    {
        Gate::authorize('create', Equipamento::class);
        $dados = $request->validated();

        $equipamento = new Equipamento($dados);
        $aviso = $this->alocarSeAtivo($equipamento, $dados);
        if ($aviso && !Gate::allows('desativar', $equipamento)) {
            return back()->withErrors(['ip' => $aviso])->withInput();
        }
        $tipoPorta = null;
        DB::transaction(function () use ($equipamento, $dados, $request, &$tipoPorta) {
            $this->ajustarModeloSwitch($equipamento);
            $equipamento->save();
            $equipamento->sincronizarTipos(array_filter($dados['tipos'] ?? []));
            $this->aplicarLigacao($request, $equipamento, $dados);
            $tipoPorta = \App\Support\Ligacao::aplicarTipoPorta($equipamento);
            $this->aplicarAp($request, $equipamento, $dados);
        });
        $this->avisarTipoPorta($tipoPorta ?? null, $equipamento);

        $this->flashAlocacao($aviso, $equipamento->ativo ? 'Equipamento cadastrado com sucesso!' : 'Equipamento cadastrado como desativado.');
        return $this->voltar($equipamento);
    }

    public function show(Equipamento $equipamento)
    {
        Gate::authorize('view', $equipamento);
        $equipamento->load('rede', 'files', 'ap', 'tipos', 'interfaces.rede', 'patchPanel.rack.telecomRoom', 'patchPanel.rack.predio', 'switchLigado.rack');
        // redes para as interfaces adicionais (as mesmas que o usuário pode escolher no equipamento)
        $redes = Gate::allows('update', $equipamento) ? $this->redesPermitidas() : collect();
        return view('equipamentos.show', compact('equipamento', 'redes'));
    }

    public function edit(Equipamento $equipamento)
    {
        Gate::authorize('update', $equipamento);
        $redes = $this->redesPermitidas();
        $tiposEquipamento = TipoEquipamento::orderBy('nome')->get();
        $equipamento->load('tipos');
        $ligacao = $this->dadosLigacao($equipamento);
        $modelosSwitch = \App\Models\ModeloSwitch::with('redes')->orderBy('fabricante')->orderBy('nome')->get();
        $tiposAp = \App\Models\TipoAp::with('redes')->orderBy('fabricante')->orderBy('nome')->get();
        $predios = \App\Models\Predio::orderBy('nome')->get(['id', 'nome']);
        $plantasAp = \App\Models\Planta::empilhar(\App\Models\Planta::get(['id', 'name', 'predio_id']));
        $equipamento->load('ap.predio', 'ap.planta');
        return view('equipamentos.form', compact('equipamento', 'redes', 'tiposEquipamento', 'ligacao', 'modelosSwitch', 'tiposAp', 'predios', 'plantasAp'));
    }

    public function update(EquipamentoRequest $request, Equipamento $equipamento)
    {
        Gate::authorize('update', $equipamento);
        $dados = $request->validated();

        $equipamento->fill($dados);
        $aviso = $this->alocarSeAtivo($equipamento, $dados);
        if ($aviso && !Gate::allows('desativar', $equipamento)) {
            // sem IP o equipamento ficaria desativado e fora da rede: para o administrador de rede, nada é salvo
            return back()->withErrors(['ip' => $aviso])->withInput();
        }
        $tipoPorta = null;
        DB::transaction(function () use ($equipamento, $dados, $request, &$tipoPorta) {
            $this->ajustarModeloSwitch($equipamento);
            $equipamento->save();
            $equipamento->sincronizarTipos(array_filter($dados['tipos'] ?? []));
            $this->aplicarLigacao($request, $equipamento, $dados);
            $tipoPorta = \App\Support\Ligacao::aplicarTipoPorta($equipamento);
            $this->aplicarAp($request, $equipamento, $dados);
        });
        $this->avisarTipoPorta($tipoPorta ?? null, $equipamento);

        $this->flashAlocacao($aviso, $equipamento->ativo ? 'Equipamento atualizado com sucesso!' : 'Equipamento salvo como desativado (sem IP e sem rede).');
        return $this->voltar($equipamento);
    }

    public function destroy(Equipamento $equipamento)
    {
        Gate::authorize('delete', $equipamento);
        if ($sw = $equipamento->networkSwitch) {
            session()->flash('alert-danger', "O equipamento {$equipamento->rotulo} é um switch no rack {$sw->rack?->nome}. Exclua o switch antes.");
            return back();
        }
        DB::transaction(function () use ($equipamento) {
            foreach ($equipamento->files as $file) {
                Storage::delete($file->path);
                $file->delete();
            }
            // o AP iria junto pela chave estrangeira; apagando antes ele também fica no log
            $equipamento->ap?->delete();
            $equipamento->delete();
        });
        session()->flash('alert-success', "Equipamento {$equipamento->macaddress} excluído.");
        return redirect()->route('equipamentos.index');
    }

    /**
     * Próximo IP livre de uma rede e um resumo dela (usado pelo formulário ao escolher a rede).
     * Administrador de rede só consulta as redes dele.
     */
    public function proximoIp(Request $request)
    {
        Gate::authorize('create', Equipamento::class);
        $rede = Rede::findOrFail($request->integer('rede_id'));
        abort_unless(Gate::allows('admin') || in_array($rede->id, auth()->user()->idsRedesAdministradas(), true), 403);

        $ip = NetworkOps::nextIpAvailable($rede->ipsOcupados(), $rede->iprede, (int) $rede->cidr, $rede->gateway);

        return response()->json([
            'ip' => $ip ?: null,
            'livres' => max(0, NetworkOps::numberAvailableIPs($rede)),
            'faixa' => "{$rede->iprede}/{$rede->cidr}",
            'primeiro' => NetworkOps::findFirstIP($rede->iprede, (int) $rede->cidr) ?: null,
            'ultimo' => NetworkOps::findLastIP($rede->iprede, (int) $rede->cidr) ?: null,
            'gateway' => $rede->gateway,
            'vlan' => $rede->vlan,
            'dhcp' => (bool) $rede->active_dhcp,
        ]);
    }

    /**
     * O IP digitado serve na rede? Mesmas regras do NetworkOps::aloca ao salvar:
     * formato IPv4, dentro da faixa, não é o gateway e não está com outro equipamento da rede.
     * "ignorar" é o id do equipamento em edição (o IP dele mesmo conta como livre).
     */
    public function verificarIp(Request $request)
    {
        Gate::authorize('create', Equipamento::class);
        $rede = Rede::findOrFail($request->integer('rede_id'));
        abort_unless(Gate::allows('admin') || in_array($rede->id, auth()->user()->idsRedesAdministradas(), true), 403);

        $ip = trim((string) $request->query('ip'));
        $resposta = fn (bool $livre, string $motivo, array $extra = []) => response()->json(['livre' => $livre, 'motivo' => $motivo] + $extra);

        if ($ip === '') {
            return $resposta(true, 'Em branco: o próximo IP livre da rede é usado ao salvar.');
        }
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return $resposta(false, 'Não é um IPv4 válido.');
        }
        if (!NetworkOps::pertenceRede($ip, $rede->iprede, $rede->cidr)) {
            return $resposta(false, "Fora da faixa da rede ({$rede->iprede}/{$rede->cidr}).");
        }
        if ($ip === $rede->gateway) {
            return $resposta(false, 'É o gateway da rede.');
        }
        // "ignorar": equipamento em edição; "ignorar_interface": interface adicional em edição
        $ocupante = $rede->ocupanteDoIp($ip,
            $request->filled('ignorar') ? $request->integer('ignorar') : null,
            $request->filled('ignorar_interface') ? $request->integer('ignorar_interface') : null);
        if ($ocupante) {
            $dono = $ocupante instanceof \App\Models\InterfaceRede ? $ocupante->equipamento : $ocupante;
            $rotulo = $ocupante instanceof \App\Models\InterfaceRede
                ? "{$dono->rotulo} (interface {$ocupante->rotulo} {$ocupante->macaddress})"
                : $dono->rotulo;
            return $resposta(false, "Já está em uso por {$rotulo}.", [
                'ocupante' => ['rotulo' => $rotulo, 'url' => route('equipamentos.show', $dono)],
            ]);
        }

        return $resposta(true, 'IP livre nesta rede.');
    }

    /**
     * Modelo de switch só fica em equipamento de rede de switches. Desativado (sem rede) mantém o modelo.
     * Se o equipamento já é um switch no rack, o switch passa para o mesmo modelo.
     */
    private function ajustarModeloSwitch(Equipamento $equipamento): void
    {
        if ($equipamento->rede_id && !Equipamento::modelosDaRede($equipamento->rede_id)) {
            $equipamento->modelo_switch_id = null;
            // rack é só para switch
            if (!($equipamento->exists && $equipamento->networkSwitch)) {
                $equipamento->rack_id = null;
            }
        }
        // tipo de AP: só em rede de APs; o AP do prédio acompanha o tipo do equipamento
        if ($equipamento->rede_id && !Equipamento::tiposApDaRede($equipamento->rede_id)) {
            $equipamento->tipo_ap_id = null;
        }
        $ap = $equipamento->exists ? $equipamento->ap : null;
        if ($ap && $equipamento->tipo_ap_id && $ap->tipo_ap_id !== (int) $equipamento->tipo_ap_id) {
            $ap->update(['tipo_ap_id' => $equipamento->tipo_ap_id, 'user_id' => auth()->id()]);
        }
        $switch = $equipamento->exists ? $equipamento->networkSwitch : null;
        if ($switch && $equipamento->modelo_switch_id && $switch->modelo_switch_id !== (int) $equipamento->modelo_switch_id) {
            $switch->update(['modelo_switch_id' => $equipamento->modelo_switch_id]);
            // tipos em portas que deixaram de existir
            $total = (int) ($switch->fresh('modeloSwitch')->modeloSwitch?->qtde_portas ?: 24);
            $switch->portasSwitch()->where('porta', '>', $total)->get()->each->delete();
        }
    }

    /**
     * Para o formulário (só admin): patch panels e switches com rótulo e portas, os patch cords
     * e as portas já ocupadas por outros equipamentos. O JS monta as listas de portas com isso.
     */
    private function dadosLigacao(Equipamento $equipamento): ?array
    {
        if (!Gate::allows('admin')) {
            return null;
        }
        $local = fn ($rack) => collect([$rack?->predio?->nome, $rack?->telecomRoom?->nome, $rack ? 'rack ' . $rack->nome : null])->filter()->join(' · ');

        $pps = \App\Models\PatchPanel::with('rack.predio', 'rack.telecomRoom')->get()
            ->sortBy(fn ($p) => [$local($p->rack), $p->ordem, $p->nome])
            ->map(fn ($p) => ['id' => $p->id, 'nome' => $p->nome, 'local' => $local($p->rack), 'portas' => (int) $p->qtde_portas, 'predio' => $p->rack?->predio_id,
                // rótulo das portas: prefixo-porta, ex.: TR1-A-2-5
                'prefixo' => $p->prefixoPortas()])->values();
        $sws = \App\Models\NetworkSwitch::with('rack.predio', 'rack.telecomRoom', 'modeloSwitch')->get()
            ->sortBy(fn ($s) => [$local($s->rack), $s->ordem])
            ->map(fn ($s) => ['id' => $s->id, 'nome' => $s->hostname, 'local' => $local($s->rack), 'portas' => (int) ($s->modeloSwitch?->qtde_portas ?: 24), 'predio' => $s->rack?->predio_id])->values();

        $outros = Equipamento::whereKeyNot($equipamento->id)
            ->where(fn ($q) => $q->whereNotNull('patch_panel_id')->orWhereNotNull('network_switch_id'))
            ->get(['id', 'patrimonio', 'macaddress', 'patch_panel_id', 'porta_patch_panel', 'network_switch_id', 'porta_switch']);

        return [
            'racks' => \App\Models\Rack::with('predio', 'telecomRoom')->get()
                ->map(fn ($r) => ['id' => $r->id, 'nome' => $r->nome, 'local' => collect([$r->predio?->nome, $r->telecomRoom?->nome])->filter()->join(' · ')])
                ->sortBy(fn ($r) => [$r['local'], $r['nome']])->values(),
            'patchPanels' => $pps,
            'switches' => $sws,
            // prédios de cada rede: "rede_id" => [predio_id, ...]; o formulário só mostra patch panels e switches deles
            'prediosRede' => \App\Models\Rede::with('predios:id')->get()
                ->mapWithKeys(fn ($r) => [$r->id => $r->predios->pluck('id')->all()]),
            // "pp:porta" => [sw, porta] e "sw:porta" => [pp, porta]
            'cabos' => \App\Models\Conexao::get()->mapWithKeys(fn ($c) => [
                "pp{$c->patch_panel_id}:{$c->porta_patch_panel}" => [$c->network_switch_id, $c->porta_switch],
                "sw{$c->network_switch_id}:{$c->porta_switch}" => [$c->patch_panel_id, $c->porta_patch_panel],
            ]),
            // portas com outro equipamento: "pp12:3" / "sw4:7" => rótulo
            'ocupadas' => $outros->mapWithKeys(fn ($o) => [
                ($o->patch_panel_id ? "pp{$o->patch_panel_id}:{$o->porta_patch_panel}" : "sw{$o->network_switch_id}:{$o->porta_switch}") => $o->rotulo,
            ]),
            // salas das portas dos patch panels: "pp12:3" => "Sala 104"
            'salas' => \App\Models\PatchPanelSala::with('sala')->get()
                ->mapWithKeys(fn ($v) => ["pp{$v->patch_panel_id}:{$v->porta}" => $v->sala?->nome]),
        ];
    }

    /**
     * Porta de patch panel / switch do formulário. Só o admin mexe: pode mover patch cords no rack.
     * Erro de porta (ocupada etc.) desfaz tudo (estamos dentro da transação) e volta ao formulário.
     */
    private function aplicarLigacao(Request $request, Equipamento $equipamento, array $dados): void
    {
        if (!Gate::allows('admin') || !$request->has('ligacao')) {
            return;
        }
        $int = fn ($k) => isset($dados[$k]) && $dados[$k] !== '' ? (int) $dados[$k] : null;

        // rack do equipamento (opcional); se ele é switch, o switch vai junto para o rack
        $switch = $equipamento->networkSwitch;
        $rackId = ($equipamento->modelo_switch_id || $switch) ? $int('rack_id') : null;   // rack só para switch
        if ((int) $equipamento->rack_id !== (int) $rackId) {
            $equipamento->rack_id = $rackId;   // fora do fillable: só o admin define
            $equipamento->save();
        }
        if ($switch && $rackId && (int) $switch->rack_id !== $rackId) {
            $switch->update([
                'rack_id' => $rackId,
                'ordem' => \App\Models\NetworkSwitch::where('rack_id', $rackId)->max('ordem') + 1,
            ]);
        }
        // equipamento de rede de switches com modelo e rack: já entra no rack como switch
        if (!$switch && $rackId && $equipamento->modelo_switch_id) {
            \App\Models\NetworkSwitch::create([
                'equipamento_id' => $equipamento->id,
                'rack_id' => $rackId,
                'modelo_switch_id' => $equipamento->modelo_switch_id,
                'ordem' => \App\Models\NetworkSwitch::where('rack_id', $rackId)->max('ordem') + 1,
                'user_id' => auth()->id(),
            ]);
        }

        \App\Support\Ligacao::aplicar($equipamento, $int('pp_id'), $int('pp_porta'), $int('sw_id'), $int('sw_porta'));
    }

    /**
     * AP no prédio (só admin, e só em rede de APs: o bloco do formulário vem com "ap_form").
     * Com prédio: cria ou atualiza o AP (trocar de prédio tira o AP da planta).
     * Sem prédio: o equipamento não é AP de nenhum prédio (o AP existente é removido do mapa).
     */
    private function aplicarAp(Request $request, Equipamento $equipamento, array $dados): void
    {
        if (!Gate::allows('admin') || !$request->has('ap_form') || !$equipamento->tipo_ap_id) {
            return;
        }
        $campos = $dados['ap'] ?? [];
        $ap = $equipamento->ap()->first();
        $predioId = !empty($campos['predio_id']) ? (int) $campos['predio_id'] : null;

        if (!$predioId) {
            $ap?->delete();
            return;
        }

        // rádio e instalação ficam no AP (formulário do AP / mapa de cobertura); aqui só prédio e planta
        $valores = [
            'tipo_ap_id' => $equipamento->tipo_ap_id,
            'predio_id' => $predioId,
            'user_id' => auth()->id(),
        ];
        if (!empty($campos['montagem'])) {
            $valores['montagem'] = $campos['montagem'];   // teto ou parede
        }

        // planta: o AP aparece no mapa de cobertura dela. Planta nova (ou AP sem posição): no centro,
        // para arrastar até o lugar certo. Sem planta: fora do mapa.
        $plantaId = !empty($campos['planta_id']) ? (int) $campos['planta_id'] : null;
        if (!$plantaId) {
            $valores += ['planta_id' => null, 'x' => null, 'y' => null];
        } elseif (!$ap || $ap->planta_id !== $plantaId || !$ap->posicionado()) {
            $valores += ['planta_id' => $plantaId, 'x' => 50, 'y' => 50];
        }

        if ($ap) {
            $ap->update($valores);
        } else {
            Ap::create($valores + ['equipamento_id' => $equipamento->id, 'montagem' => 'teto', 'altura' => 2.8, 'azimute' => 0, 'ajuste_potencia' => 0]);
        }
    }

    /** Mensagem sobre o tipo da porta do patch panel (mapeado no tipo do equipamento) */
    private function avisarTipoPorta(?string $resultado, Equipamento $equipamento): void
    {
        if (!in_array($resultado, ['aplicado', 'sem_vinculo'], true)) {
            return;
        }
        $equipamento->loadMissing('patchPanel.rack.telecomRoom');
        $porta = $equipamento->patchPanel?->rotuloPorta($equipamento->porta_patch_panel) ?? '';
        $tipo = \App\Models\TipoPorta::find($equipamento->tipoPortaMapeado())?->nome;
        session()->flash('alert-info', $resultado === 'aplicado'
            ? "A porta {$porta} do patch panel agora é do tipo \"{$tipo}\" (tipo do equipamento)."
            : "A porta {$porta} ainda não tem sala vinculada: ela receberá o tipo \"{$tipo}\" quando for vinculada.");
    }

    /** Volta para o equipamento ou, se o usuário perdeu o acesso (desativado = sem rede), para a lista */
    private function voltar(Equipamento $equipamento)
    {
        return Gate::allows('view', $equipamento)
            ? redirect()->route('equipamentos.show', $equipamento)
            : redirect()->route('equipamentos.index');
    }

    /** Redes que o usuário pode escolher: todas para o admin, só as dele para o administrador de rede */
    private function redesPermitidas()
    {
        return Gate::allows('admin')
            ? Rede::orderBy('nome')->get()
            : auth()->user()->redesAdministradas()->get();
    }

    /** Desativa: perde IP e rede, sai do DHCP */
    public function desativar(Equipamento $equipamento)
    {
        Gate::authorize('desativar', $equipamento);
        $equipamento->ativo = false;
        $equipamento->save();
        session()->flash('alert-success', "Equipamento {$equipamento->macaddress} desativado: ficou sem IP e sem rede.");
        return $this->voltar($equipamento);
    }

    /** Ativo pede rede/IP; se a alocação falhar o equipamento fica desativado (sem IP) */
    private function alocarSeAtivo(Equipamento $equipamento, array $dados): ?string
    {
        if (!$equipamento->ativo) {
            return null;
        }
        $aviso = $equipamento->alocar($dados['rede_id'], $dados['ip'] ?? null);
        if (!$aviso) {
            return null;
        }
        return Gate::allows('desativar', $equipamento) ? $aviso . ' O equipamento ficou desativado.' : $aviso . ' Nada foi salvo.';
    }

    private function flashAlocacao(?string $aviso, string $sucesso): void
    {
        session()->flash('alert-success', $sucesso);
        if ($aviso) {
            session()->flash('alert-danger', $aviso);
        }
    }
}
