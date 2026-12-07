<?php

namespace App\Http\Controllers;

use App\Http\Requests\EquipamentoRequest;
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
        $query = Equipamento::query()->with('rede', 'tipos');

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
            });
        }
        // por padrão só os ativos; marcando "desativados", só os desativados
        $request->boolean('desativados') && Gate::allows('admin') ? $query->desativados() : $query->ativos();
        if (filled($request->rede_id)) {
            $query->where('rede_id', $request->rede_id);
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
            'equipamentos' => $this->busca($request)->orderByDesc('id')->paginate(20)->withQueryString(),
            'redes' => $redes,
            'tiposEquipamento' => TipoEquipamento::orderBy('nome')->get(),
            'totais' => $totais,
        ]);
    }

    /** Exporta a busca atual em CSV (abre no Excel/LibreOffice) */
    public function exportar(Request $request)
    {
        Gate::authorize('viewAny', Equipamento::class);
        $equipamentos = $this->busca($request)->orderBy('id')->get();

        return response()->streamDownload(function () use ($equipamentos) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF"); // BOM: acentos certos no Excel
            fputcsv($saida, ['patrimonio', 'descricao', 'macaddress', 'local', 'ativo', 'ip', 'rede', 'tipos'], ';');
            foreach ($equipamentos as $e) {
                fputcsv($saida, [
                    $e->patrimonio, $e->descricao, $e->macaddress, $e->local,
                    $e->ativo ? 'sim' : 'não', $e->ip, $e->rede?->nome,
                    $e->tipos->pluck('nome')->implode(', '),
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
        DB::transaction(function () use ($equipamento, $dados) {
            $equipamento->save();
            $equipamento->sincronizarTipos($dados['tipos'] ?? []);
        });

        $this->flashAlocacao($aviso, $equipamento->ativo ? 'Equipamento cadastrado com sucesso!' : 'Equipamento cadastrado como desativado.');
        return $this->voltar($equipamento);
    }

    public function show(Equipamento $equipamento)
    {
        Gate::authorize('view', $equipamento);
        $equipamento->load('rede', 'files', 'ap', 'tipos');
        return view('equipamentos.show', compact('equipamento'));
    }

    public function edit(Equipamento $equipamento)
    {
        Gate::authorize('update', $equipamento);
        $redes = $this->redesPermitidas();
        $tiposEquipamento = TipoEquipamento::orderBy('nome')->get();
        $equipamento->load('tipos');
        return view('equipamentos.form', compact('equipamento', 'redes', 'tiposEquipamento'));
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
        DB::transaction(function () use ($equipamento, $dados) {
            $equipamento->save();
            $equipamento->sincronizarTipos($dados['tipos'] ?? []);
        });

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

        $ocupados = $rede->equipamentos()->whereNotNull('ip')->pluck('ip')->all();
        $ip = NetworkOps::nextIpAvailable($ocupados, $rede->iprede, (int) $rede->cidr, $rede->gateway);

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
        $ocupante = $rede->equipamentos()->where('ip', $ip)
            ->when($request->filled('ignorar'), fn ($q) => $q->where('id', '!=', $request->integer('ignorar')))
            ->first();
        if ($ocupante) {
            return $resposta(false, "Já está em uso por {$ocupante->rotulo}.", [
                'ocupante' => ['rotulo' => $ocupante->rotulo, 'url' => route('equipamentos.show', $ocupante)],
            ]);
        }

        return $resposta(true, 'IP livre nesta rede.');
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
