<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApRequest;
use App\Models\Ap;
use App\Models\Conexao;
use App\Models\NetworkSwitch;
use App\Models\PatchPanel;
use App\Models\PatchPanelSala;
use App\Models\Planta;
use App\Models\Predio;
use App\Models\TipoAp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ApController extends Controller
{
    /** Aba Wi-Fi do prédio: plantas (mapa de calor) e lista de APs */
    public function index(Predio $predio)
    {
        Gate::authorize('admin');

        $aps = $predio->aps()->with('tipo', 'planta', 'patchPanel.rack', 'networkSwitch')->orderBy('nome')->get();

        return view('aps.index', [
            'predio' => $predio,
            'aps' => $aps,
            'plantas' => $predio->plantas()->withCount('aps')->orderBy('name')->get(),
            'temTipos' => TipoAp::exists(),
        ]);
    }

    public function create(Predio $predio)
    {
        Gate::authorize('admin');
        return view('aps.form', $this->dadosFormulario($predio, new Ap([
            'montagem' => 'teto', 'altura' => 2.8, 'azimute' => 0, 'ajuste_potencia' => 0,
            'tipo_ap_id' => TipoAp::orderBy('id')->value('id'),
            'nome' => 'AP-' . str_pad((string) ($predio->aps()->count() + 1), 2, '0', STR_PAD_LEFT),
        ])));
    }

    public function store(ApRequest $request, Predio $predio)
    {
        Gate::authorize('admin');
        Ap::create($request->dados() + ['predio_id' => $predio->id, 'user_id' => auth()->id()]);
        session()->flash('alert-success', 'AP cadastrado com sucesso!');
        return redirect()->route('predios.wifi', ['predio' => $predio]);
    }

    public function edit(Ap $ap)
    {
        Gate::authorize('admin');
        return view('aps.form', $this->dadosFormulario($ap->predio, $ap));
    }

    public function update(ApRequest $request, Ap $ap)
    {
        Gate::authorize('admin');
        $ap->update($request->dados() + ['user_id' => auth()->id()]);
        session()->flash('alert-success', 'AP atualizado com sucesso!');
        return redirect()->route('predios.wifi', ['predio' => $ap->predio_id]);
    }

    public function destroy(Ap $ap)
    {
        Gate::authorize('admin');
        $predioId = $ap->predio_id;
        $ap->delete();
        session()->flash('alert-success', "AP {$ap->nome} removido.");
        return redirect()->route('predios.wifi', ['predio' => $predioId]);
    }

    /**
     * Ajustes feitos no mapa de calor (JSON): posição na planta, montagem, azimute, altura,
     * canais e potência. Só os campos enviados mudam.
     */
    public function posicionar(Request $request, Ap $ap)
    {
        Gate::authorize('admin');

        $dados = $request->validate([
            'planta_id' => ['sometimes', 'nullable', Rule::exists('plantas', 'id')->where('predio_id', $ap->predio_id)],
            'x' => 'sometimes|nullable|numeric|between:0,100',
            'y' => 'sometimes|nullable|numeric|between:0,100',
            'montagem' => 'sometimes|in:' . implode(',', array_keys(Ap::MONTAGENS)),
            'azimute' => 'sometimes|integer|between:0,359',
            'altura' => 'sometimes|numeric|between:0.3,20',
            'canal_2g' => ['sometimes', 'nullable', 'integer', Rule::in([TipoAp::CANAL_AUTO, ...TipoAp::CANAIS_2G])],
            'canal_5g' => ['sometimes', 'nullable', 'integer', Rule::in([TipoAp::CANAL_AUTO, ...TipoAp::CANAIS_5G])],
            'largura_2g' => ['sometimes', 'nullable', 'integer', Rule::in(TipoAp::LARGURAS_2G)],
            'largura_5g' => ['sometimes', 'nullable', 'integer', Rule::in(TipoAp::LARGURAS_5G)],
            'ajuste_potencia' => ['sometimes', 'numeric', Rule::in(array_keys(Ap::AJUSTES_POTENCIA))],
        ]);

        // tirar da planta limpa a posição
        if (array_key_exists('planta_id', $dados) && $dados['planta_id'] === null) {
            $dados['x'] = $dados['y'] = null;
        }

        $ap->update($dados + ['user_id' => auth()->id()]);

        return response()->json(['success' => true, 'ap' => $ap->fresh()->paraJs()]);
    }

    private function dadosFormulario(Predio $predio, Ap $ap): array
    {
        $patchPanels = PatchPanel::with('rack.telecomRoom')
            ->whereHas('rack', fn ($q) => $q->where('predio_id', $predio->id))
            ->get()
            ->sortBy(fn ($pp) => ($pp->rack->telecomRoom?->nome ?? '') . '|' . $pp->rack->nome . '|' . $pp->nome);
        $switches = NetworkSwitch::with('rack.telecomRoom', 'modeloSwitch')
            ->whereHas('rack', fn ($q) => $q->where('predio_id', $predio->id))
            ->get()
            ->sortBy(fn ($sw) => ($sw->rack->telecomRoom?->nome ?? '') . '|' . $sw->rack->nome . '|' . $sw->hostname);

        // patch cords e salas das portas dos patch panels do prédio (para preencher o switch sozinho)
        $cabos = Conexao::with('networkSwitch')->whereIn('patch_panel_id', $patchPanels->pluck('id'))->get()
            ->mapWithKeys(fn ($c) => [$c->patch_panel_id . ':' . $c->porta_patch_panel => [
                'sw' => $c->network_switch_id, 'porta' => $c->porta_switch, 'nome' => $c->networkSwitch?->hostname,
            ]]);
        $salas = PatchPanelSala::with('sala')->whereIn('patch_panel_id', $patchPanels->pluck('id'))->get()
            ->mapWithKeys(fn ($v) => [$v->patch_panel_id . ':' . $v->porta => $v->sala?->nome]);

        return [
            'predio' => $predio,
            'ap' => $ap,
            'tipos' => TipoAp::orderBy('fabricante')->orderBy('nome')->get(),
            'patchPanels' => $patchPanels,
            'switches' => $switches,
            'cabos' => $cabos,
            'salasPortas' => $salas,
        ];
    }
}
