<?php

namespace App\Http\Controllers;

use App\Models\NetworkSwitch;
use App\Models\ModeloSwitch;
use App\Models\PatchPanel;
use App\Models\PatchPanelSala;
use App\Models\Conexao;
use App\Models\PortaSwitch;
use App\Models\TipoPortaSwitch;
use Illuminate\Support\Facades\DB;
use App\Models\Rack;
use App\Http\Requests\NetworkSwitchRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NetworkSwitchController extends Controller
{
    public function create(Request $request)
    {
        Gate::authorize('admin');

        return view('switches.form', $this->dadosFormulario(new NetworkSwitch) + [
            'rack_selecionado' => $request->input('rack_id'),
        ]);
    }

    public function store(NetworkSwitchRequest $request)
    {
        Gate::authorize('admin');

        $validated = $request->validated();

        $validated['ordem'] = NetworkSwitch::where('rack_id', $request->rack_id)->max('ordem') + 1;

        $switch = NetworkSwitch::create($validated);
        $this->modeloNoEquipamento($switch);

        session()->flash('alert-success', 'Switch criado com sucesso!');
        return redirect()->route('racks.show', ['rack' => $switch->rack_id]);
    }

    public function show(NetworkSwitch $switch)
    {
        Gate::authorize('admin');

        $conexoes = $switch->conexoes()->with('patchPanel.rack')->get();

        // Sala/tipo vinculados a cada porta de patch panel conectada
        $vinculos = PatchPanelSala::with('sala.predio', 'tipoPorta')
            ->whereIn('patch_panel_id', $conexoes->pluck('patch_panel_id')->unique())
            ->get()
            ->keyBy(fn ($v) => $v->patch_panel_id . ':' . $v->porta);

        // equipamento em cada porta: ligado direto ou na porta do patch panel do patch cord
        $equipamentosPorPorta = \App\Models\Equipamento::where('network_switch_id', $switch->id)->get()->keyBy('porta_switch');
        $porPP = $conexoes->keyBy(fn ($c) => $c->patch_panel_id . ':' . $c->porta_patch_panel);
        if ($porPP->isNotEmpty()) {
            \App\Models\Equipamento::whereIn('patch_panel_id', $conexoes->pluck('patch_panel_id')->unique())->get()
                ->each(function ($e) use ($porPP, $equipamentosPorPorta) {
                    if ($c = $porPP->get($e->patch_panel_id . ':' . $e->porta_patch_panel)) {
                        $equipamentosPorPorta->put($c->porta_switch, $e);
                    }
                });
        }

        return view('switches.show', [
            'switch' => $switch,
            'equipamentosPorPorta' => $equipamentosPorPorta,
            'conexoesPorPorta' => $conexoes->keyBy('porta_switch'),
            'vinculos' => $vinculos,
            'patchPanelsParaConectar' => $this->patchPanelsParaConectar($switch),
            'tiposPortaSwitch' => TipoPortaSwitch::with('redes')->orderBy('nome')->get(),
            'tiposPorPorta' => $switch->portasSwitch()->pluck('tipo_porta_switch_id', 'porta'),
        ]);
    }

    /**
     * Patch panels do mesmo prédio (os do mesmo rack primeiro), com portas ocupadas e salas/ambientes,
     * para o formulário "Conectar" da página do switch.
     */
    private function patchPanelsParaConectar(NetworkSwitch $switch): array
    {
        $patchPanels = PatchPanel::with('rack.telecomRoom')
            ->whereHas('rack', fn ($q) => $q->where('predio_id', $switch->rack->predio_id))
            ->get();
        $ids = $patchPanels->pluck('id');

        $ocupadas = Conexao::with('networkSwitch')->whereIn('patch_panel_id', $ids)->get()
            ->groupBy('patch_panel_id');
        $salas = PatchPanelSala::with('sala')->whereIn('patch_panel_id', $ids)->get()
            ->groupBy('patch_panel_id');

        return $patchPanels
            ->sortBy(fn ($pp) => [$pp->rack_id === $switch->rack_id ? 0 : 1, $pp->rack->nome, $pp->ordem, $pp->nome])
            ->map(fn ($pp) => [
                'id' => $pp->id,
                'nome' => $pp->nome,
                'rack' => $pp->rack->nome . ($pp->rack->telecomRoom ? ' · ' . $pp->rack->telecomRoom->nome : ''),
                'mesmoRack' => $pp->rack_id === $switch->rack_id,
                'portas' => (int) $pp->qtde_portas,
                'ocupadas' => ($ocupadas[$pp->id] ?? collect())
                    ->mapWithKeys(fn ($c) => [$c->porta_patch_panel => ($c->networkSwitch?->hostname ?? 'switch') . ' porta ' . $c->porta_switch]),
                'salas' => ($salas[$pp->id] ?? collect())
                    ->mapWithKeys(fn ($v) => [$v->porta => $v->sala?->nome]),
            ])
            ->values()
            ->all();
    }

    /**
     * Define (ou remove, se vazio) o tipo de uma porta do switch.
     */
    public function salvarTipoPorta(Request $request, NetworkSwitch $switch, int $porta)
    {
        Gate::authorize('admin');

        $total = (int) ($switch->modeloSwitch?->qtde_portas ?: 24);
        if ($porta < 1 || $porta > $total) {
            return response()->json(['message' => "O switch {$switch->hostname} tem apenas {$total} portas."], 422);
        }

        $dados = $request->validate([
            'tipo_porta_switch_id' => 'nullable|integer|exists:tipo_portas_switch,id',
        ]);

        if (empty($dados['tipo_porta_switch_id'])) {
            PortaSwitch::where('network_switch_id', $switch->id)->where('porta', $porta)->get()->each->delete();
            return response()->json(['success' => true, 'tipo' => null]);
        }

        $portaSwitch = PortaSwitch::updateOrCreate(
            ['network_switch_id' => $switch->id, 'porta' => $porta],
            ['tipo_porta_switch_id' => $dados['tipo_porta_switch_id'], 'user_id' => auth()->id()]
        );

        return response()->json(['success' => true, 'tipo' => $portaSwitch->tipo()->first(['id', 'nome', 'cor'])]);
    }

    /**
     * Define (ou remove, se vazio) o mesmo tipo em várias portas do switch de uma vez.
     */
    public function salvarTipoPortas(Request $request, NetworkSwitch $switch)
    {
        Gate::authorize('admin');

        $total = (int) ($switch->modeloSwitch?->qtde_portas ?: 24);
        $dados = $request->validate([
            'portas' => 'required|array|min:1',
            'portas.*' => "integer|distinct|between:1,{$total}",
            'tipo_porta_switch_id' => 'nullable|integer|exists:tipo_portas_switch,id',
        ], [
            'portas.required' => 'Selecione ao menos uma porta.',
            'portas.*.between' => "O switch {$switch->hostname} tem apenas {$total} portas.",
        ]);

        $portas = array_map('intval', $dados['portas']);
        $tipoId = $dados['tipo_porta_switch_id'] ?? null;

        // porta a porta (e não upsert) para cada mudança ficar no log
        DB::transaction(function () use ($switch, $portas, $tipoId) {
            if (!$tipoId) {
                PortaSwitch::where('network_switch_id', $switch->id)->whereIn('porta', $portas)->get()->each->delete();
                return;
            }
            foreach ($portas as $p) {
                PortaSwitch::updateOrCreate(
                    ['network_switch_id' => $switch->id, 'porta' => $p],
                    ['tipo_porta_switch_id' => $tipoId, 'user_id' => auth()->id()]
                );
            }
        });

        return response()->json(['success' => true, 'portas' => count($portas)]);
    }

    public function edit(NetworkSwitch $switch)
    {
        Gate::authorize('admin');

        return view('switches.form', $this->dadosFormulario($switch));
    }

    /** O equipamento do switch fica com o mesmo modelo e rack (relacionamento nos dois sentidos) */
    private function modeloNoEquipamento(NetworkSwitch $switch): void
    {
        $equipamento = $switch->fresh('equipamento')->equipamento;
        if (!$equipamento) {
            return;
        }
        if ($switch->modelo_switch_id) {
            $equipamento->modelo_switch_id = $switch->modelo_switch_id;
        }
        if ($switch->rack_id) {
            $equipamento->rack_id = $switch->rack_id;
        }
        if ($equipamento->isDirty()) {
            $equipamento->save();
        }
    }

    /**
     * Racks, modelos (com as redes) e os equipamentos que podem ser o switch: ativos nas redes
     * de algum modelo e que ainda não são switch (mais o atual, na edição). O JS filtra pelo modelo.
     */
    private function dadosFormulario(NetworkSwitch $switch): array
    {
        $equipamentos = \App\Models\Equipamento::ativos()
            ->whereIn('rede_id', DB::table('rede_modelo_switch')->select('rede_id'))
            ->whereDoesntHave('networkSwitch')
            ->with('modeloSwitch')
            ->get();
        if ($switch->equipamento) {
            $equipamentos->push($switch->equipamento);
        }

        return [
            'switch' => $switch,
            'racks' => Rack::with('telecomRoom', 'predio')->orderBy('predio_id')->orderBy('telecom_room_id')->orderBy('nome')->get(),
            'modelos' => ModeloSwitch::with('redes')->orderBy('fabricante')->orderBy('nome')->get(),
            'equipamentos' => $equipamentos->sortBy(fn ($e) => $e->rotulo, SORT_NATURAL)->values(),
        ];
    }

    public function update(NetworkSwitchRequest $request, NetworkSwitch $switch)
    {
        Gate::authorize('admin');

        $switch->update($request->validated());
        $this->modeloNoEquipamento($switch);

        // Tipos em portas que deixaram de existir (modelo com menos portas) são removidos
        $total = (int) ($switch->fresh('modeloSwitch')->modeloSwitch?->qtde_portas ?: 24);
        $removidos = $switch->portasSwitch()->where('porta', '>', $total)->get()->each->delete()->count();

        session()->flash('alert-success', 'Switch atualizado com sucesso!'
            . ($removidos ? " Tipo removido de {$removidos} porta(s) acima da {$total}." : ''));
        return redirect()->route('switches.show', ['switch' => $switch]);
    }

    /**
     * Tela de conferência antes de excluir: mostra tudo que será apagado junto.
     */
    public function confirmarExclusao(NetworkSwitch $switch)
    {
        Gate::authorize('admin');

        $switch->load('rack.predio', 'modeloSwitch');

        $conexoes = $switch->conexoes()
            ->with('patchPanel.rack')
            ->orderBy('porta_switch')
            ->get();

        $vinculos = PatchPanelSala::with('sala.predio', 'tipoPorta')
            ->whereIn('patch_panel_id', $conexoes->pluck('patch_panel_id')->unique())
            ->get()
            ->keyBy(fn ($v) => $v->patch_panel_id . ':' . $v->porta);


        return view('switches.excluir', [
            'switch' => $switch,
            'conexoes' => $conexoes,
            'vinculos' => $vinculos,
        ]);
    }

    public function destroy(Request $request, NetworkSwitch $switch)
    {
        Gate::authorize('admin');

        $request->validate([
            'confirmo' => 'accepted',
        ], [
            'confirmo.accepted' => 'Marque a confirmação para excluir o switch e suas conexões.',
        ]);

        $rack_id = $switch->rack_id;

        $conexoes = DB::transaction(function () use ($switch) {
            $switch->portasSwitch()->get()->each->delete();
            $conexoes = $switch->conexoes()->get()->each->delete()->count();
            $switch->delete();

            return $conexoes;
        });

        session()->flash('alert-success', "Switch {$switch->hostname} excluído, com {$conexoes} conexão(ões) com patch panels.");
        return redirect()->route('racks.show', ['rack' => $rack_id]);
    }
}
