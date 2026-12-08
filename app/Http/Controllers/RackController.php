<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Rack;
use App\Models\Predio;
use App\Models\TelecomRoom;
use App\Models\Conexao;
use App\Models\Equipamento;
use App\Models\PatchPanelSala;
use App\Models\PatchPanel;
use App\Models\NetworkSwitch;
use App\Http\Requests\RackRequest;
use Illuminate\Support\Facades\Gate;

class RackController extends Controller
{
    public function create(Request $request)
    {
        Gate::authorize('admin');
        $trSelecionada = $request->input('telecom_room_id');
        // compatibilidade com links antigos (?predio_id=): pré-seleciona a primeira TR do prédio
        if (!$trSelecionada && $request->filled('predio_id')) {
            $trSelecionada = TelecomRoom::where('predio_id', $request->input('predio_id'))->orderBy('nome')->value('id');
        }

        return view('racks.create', [
            'predios' => $this->prediosComTrs(),
            'tr_selecionada' => $trSelecionada,
        ]);
    }

    public function store(RackRequest $request)
    {
        Gate::authorize('admin');
        $rack = Rack::create($request->validated() + ['user_id' => auth()->id()]);
        session()->flash('alert-success', 'Rack criado com sucesso!');

        return redirect()->route('telecom-rooms.show', ['telecomRoom' => $rack->telecom_room_id]);
    }

    public function show(Rack $rack)
    {
        Gate::authorize('admin');

        return view('racks.show', [
            'rack' => $rack
        ]);
    }

    public function edit(Rack $rack)
    {
        Gate::authorize('admin');
        return view('racks.edit', [
            'rack' => $rack,
            'predios' => $this->prediosComTrs(),
        ]);
    }

    public function update(RackRequest $request, Rack $rack)
    {
        Gate::authorize('admin');
        $rack->update($request->validated() + ['user_id' => auth()->id()]);
        session()->flash('alert-success', 'Rack atualizado com sucesso!');

        return redirect()->route('racks.show', ['rack' => $rack]);
    }

    public function destroy(Rack $rack)
    {
        Gate::authorize('admin');

        if ($rack->patchPanels->isNotEmpty() || $rack->networkSwitches->isNotEmpty()) {
            session()->flash('alert-danger', "Não foi possível excluir o rack {$rack->nome}: ele ainda tem patch panels ou switches. Exclua ou mova-os antes.");
            return back();
        }

        $voltar = $rack->telecom_room_id
            ? route('telecom-rooms.show', ['telecomRoom' => $rack->telecom_room_id])
            : route('predios.trs', ['predio' => $rack->predio_id]);
        $rack->delete();
        session()->flash('alert-success', "Rack {$rack->nome} excluído com sucesso.");

        return redirect($voltar);
    }

    /**
     * Folha de conferência do rack para imprimir / salvar em PDF e levar ao rack.
     */
    public function imprimir(Rack $rack)
    {
        Gate::authorize('admin');

        $rack->load('predio', 'telecomRoom');

        return view('racks.imprimir', [
            'titulo' => "Patch cords do rack {$rack->nome}"
                . (($local = collect([$rack->telecomRoom?->nome, $rack->predio?->nome])->filter()->implode(' · ')) ? " — {$local}" : ''),
            'voltar' => ['url' => route('racks.show', ['rack' => $rack]), 'texto' => '← Voltar ao rack'],
            'folhas' => [$this->dadosConferencia($rack)],
        ]);
    }

    /**
     * Conferência de todos os racks do prédio num documento só (um rack por folha).
     */
    public function imprimirPredio(Predio $predio)
    {
        Gate::authorize('admin');

        $racks = Rack::with('predio', 'telecomRoom')
            ->where('predio_id', $predio->id)
            ->get()
            ->sortBy([
                fn ($a, $b) => ($a->telecomRoom?->nome ?? '') <=> ($b->telecomRoom?->nome ?? ''),
                fn ($a, $b) => $a->nome <=> $b->nome,
            ])
            ->values();

        return view('racks.imprimir', [
            'titulo' => "Patch cords dos racks — {$predio->nome}",
            'voltar' => ['url' => route('predios.trs', ['predio' => $predio]), 'texto' => '← Voltar ao prédio'],
            'predio' => $predio,
            'folhas' => $racks->map(fn ($rack) => $this->dadosConferencia($rack))->all(),
        ]);
    }

    /**
     * Relatórios por sala (para ir de sala em sala), as portas de patch panel com sala, agrupadas por sala:
     *  - pontos: patch panel, porta, tipo de porta e observações (achar os pontos);
     *  - equipamentos: o mesmo, com o equipamento ligado em cada ponto.
     */
    public function imprimirPontos(Rack $rack)
    {
        return $this->relatorioSalas('pontos', $rack);
    }

    public function imprimirPontosPredio(Predio $predio)
    {
        return $this->relatorioSalas('pontos', null, $predio);
    }

    public function imprimirEquipamentos(Rack $rack)
    {
        return $this->relatorioSalas('equipamentos', $rack);
    }

    public function imprimirEquipamentosPredio(Predio $predio)
    {
        return $this->relatorioSalas('equipamentos', null, $predio);
    }

    private function relatorioSalas(string $modo, ?Rack $rack, ?Predio $predio = null)
    {
        Gate::authorize('admin');
        $rack?->load('predio', 'telecomRoom');
        $nomeRel = $modo === 'equipamentos' ? 'Equipamentos nas salas' : 'Pontos nas salas';

        $patchPanels = PatchPanel::with('rack.telecomRoom')
            ->when($rack, fn ($q) => $q->where('rack_id', $rack->id),
                fn ($q) => $q->whereHas('rack', fn ($r) => $r->where('predio_id', $predio->id)))
            ->get();
        $vinculos = PatchPanelSala::with('sala', 'tipoPorta', 'patchPanel.rack.telecomRoom')
            ->whereIn('patch_panel_id', $patchPanels->pluck('id'))
            ->get();
        $pontos = $vinculos->filter(fn ($v) => $v->sala_id && $v->sala);
        $porPorta = $vinculos->keyBy(fn ($v) => $v->patch_panel_id . ':' . $v->porta);

        // patch cords: porta do patch panel conectada a uma porta de switch
        $conexoes = Conexao::with('networkSwitch')
            ->whereIn('patch_panel_id', $patchPanels->pluck('id'))
            ->get()
            ->keyBy(fn ($c) => $c->patch_panel_id . ':' . $c->porta_patch_panel);

        // pontos não identificados: portas de patch panel sem sala, para anotar a sala no local.
        // Em sequência: primeiro as conectadas ao switch (cabo ativo, prioridade), depois as não conectadas.
        $semSalaPorPP = fn (bool $conectadas) => $patchPanels
            ->sortBy(fn ($pp) => [$pp->rack?->nome, $pp->ordem, $pp->nome])
            ->mapWithKeys(function ($pp) use ($porPorta, $conexoes, $rack, $conectadas) {
                $portas = collect(range(1, max(0, (int) $pp->qtde_portas)))
                    ->reject(fn ($n) => ($v = $porPorta->get($pp->id . ':' . $n)) && $v->sala_id && $v->sala)
                    ->filter(fn ($n) => $conexoes->has($pp->id . ':' . $n) === $conectadas)
                    ->map(fn ($n) => [
                        'patchPanel' => $pp, 'porta' => $n,
                        'vinculo' => $porPorta->get($pp->id . ':' . $n),
                        'conexao' => $conexoes->get($pp->id . ':' . $n),
                    ])
                    ->values();
                $nome = ($rack ? '' : 'Rack ' . $pp->rack?->nome . ' · ') . 'Patch panel ' . $pp->nome . ' (' . $pp->rotuloIntervalo() . ')';
                return $portas->isEmpty() ? [] : [$nome => $portas];
            });
        $semSala = ['conectadas' => $semSalaPorPP(true), 'nao_conectadas' => $semSalaPorPP(false)];

        // equipamento ligado em cada ponto ("pp:porta")
        $equipamentos = $modo === 'equipamentos'
            ? Equipamento::with('rede', 'tipos')->whereIn('patch_panel_id', $patchPanels->pluck('id'))->get()
                ->keyBy(fn ($e) => $e->patch_panel_id . ':' . $e->porta_patch_panel)
            : collect();

        $porSala = $pontos->sortBy([
                fn ($a, $b) => strnatcasecmp($a->sala?->nome ?? '', $b->sala?->nome ?? ''),
                fn ($a, $b) => strnatcasecmp($a->rotulo, $b->rotulo),
            ])
            ->groupBy(fn ($v) => $v->sala?->nome ?? '—');

        return view('racks.imprimir-salas', [
            'modo' => $modo,
            'titulo' => $rack ? "{$nomeRel} — rack {$rack->nome}" : "{$nomeRel} — {$predio->nome}",
            'nomeRel' => $nomeRel,
            'cabecalho' => $rack ? 'Rack ' . $rack->nome : $predio->nome,
            'local' => $rack ? collect([$rack->telecomRoom?->nome, $rack->predio?->nome])->filter()->implode(' · ') : 'Todos os racks do prédio',
            'voltar' => $rack
                ? ['url' => route('racks.show', ['rack' => $rack]), 'texto' => '← Voltar ao rack']
                : ['url' => route('predios.trs', ['predio' => $predio]), 'texto' => '← Voltar ao prédio'],
            'porSala' => $porSala,
            'semSala' => $semSala,
            'equipamentos' => $equipamentos,
            'conexoes' => $conexoes,
            'mostrarRack' => !$rack,
        ]);
    }

    /** Dados da folha de conferência de um rack (patch panels, switches, conexões e vínculos) */
    private function dadosConferencia(Rack $rack): array
    {
        $patchPanels = $rack->patchPanels()->get();
        $switches = $rack->networkSwitches()->with('modeloSwitch', 'portasSwitch.tipo.redes')->get();

        // Conexões que envolvem este rack (dos dois lados)
        $conexoes = Conexao::with('networkSwitch.portasSwitch.tipo.redes', 'patchPanel.rack')
            ->where(fn ($q) => $q->whereIn('network_switch_id', $switches->pluck('id'))
                ->orWhereIn('patch_panel_id', $patchPanels->pluck('id')))
            ->get();

        // Vínculos (sala/ambiente + tipo) das portas de patch panel envolvidas
        $vinculos = PatchPanelSala::with('sala', 'tipoPorta')
            ->whereIn('patch_panel_id', $patchPanels->pluck('id')->merge($conexoes->pluck('patch_panel_id'))->unique())
            ->get()
            ->keyBy(fn ($v) => $v->patch_panel_id . ':' . $v->porta);

        return [
            'rack' => $rack,
            'patchPanels' => $patchPanels,
            'switches' => $switches,
            'conexoesPP' => $conexoes->keyBy(fn ($c) => $c->patch_panel_id . ':' . $c->porta_patch_panel),
            'conexoesSW' => $conexoes->keyBy(fn ($c) => $c->network_switch_id . ':' . $c->porta_switch),
            'vinculos' => $vinculos,
        ];
    }

    /** Prédios com suas TRs, para o select agrupado do formulário de rack */
    private function prediosComTrs()
    {
        return Predio::with(['telecomRooms' => fn ($q) => $q->orderBy('nome')])
            ->whereHas('telecomRooms')
            ->orderBy('nome')
            ->get();
    }

    public function reordenar(Rack $rack, Request $request)
    {
        Gate::authorize('admin');

        $request->validate([
            'itens' => 'required|array',
            'itens.*.tipo' => 'required|in:switch,patchpanel',
            'itens.*.id' => 'required|integer',
            'itens.*.ordem' => 'required|integer',
        ]);

        foreach ($request->itens as $item) {
            // pelo model, para a mudança de posição ficar no log
            $classe = $item['tipo'] === 'switch' ? NetworkSwitch::class : PatchPanel::class;
            $classe::where('id', $item['id'])->where('rack_id', $rack->id)->get()
                ->each->update(['ordem' => $item['ordem']]);
        }

        return response()->json(['success' => true]);
    }
}
