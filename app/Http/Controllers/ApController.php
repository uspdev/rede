<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApRequest;
use App\Models\Ap;
use App\Models\Equipamento;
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

        $aps = $predio->aps()->with('tipo', 'planta', 'equipamento')->get()->sortBy('nome', SORT_NATURAL)->values();

        return view('aps.index', [
            'predio' => $predio,
            'aps' => $aps,
            'plantas' => $predio->plantas()->withCount('aps')->orderBy('name')->get(),
            'temTipos' => TipoAp::exists(),
        ]);
    }

    public function create(Request $request, Predio $predio)
    {
        Gate::authorize('admin');
        // vindo da página do tipo de AP, já chega com o tipo e o equipamento escolhidos
        // (sem tipo na URL, o tipo cadastrado no equipamento)
        $equipamento = $request->integer('equipamento_id') ? Equipamento::find($request->integer('equipamento_id')) : null;
        return view('aps.form', $this->dadosFormulario($predio, new Ap([
            'montagem' => 'teto', 'altura' => 2.8, 'azimute' => 0, 'ajuste_potencia' => 0,
            'tipo_ap_id' => $request->integer('tipo_ap_id') ?: ($equipamento?->tipo_ap_id ?: TipoAp::orderBy('id')->value('id')),
            'equipamento_id' => $request->integer('equipamento_id') ?: null,
        ])));
    }

    public function store(ApRequest $request, Predio $predio)
    {
        Gate::authorize('admin');
        $ap = Ap::create($request->dados() + ['predio_id' => $predio->id, 'user_id' => auth()->id()]);
        $this->tipoNoEquipamento($ap);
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
        $this->tipoNoEquipamento($ap);
        session()->flash('alert-success', 'AP atualizado com sucesso!');
        return redirect()->route('predios.wifi', ['predio' => $ap->predio_id]);
    }

    public function destroy(Ap $ap)
    {
        Gate::authorize('admin');
        $predioId = $ap->predio_id;
        $nome = $ap->nome;
        $ap->delete();
        session()->flash('alert-success', "AP {$nome} removido (o equipamento continua cadastrado).");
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

    /** O equipamento do AP fica com o mesmo tipo de AP (relacionamento nos dois sentidos) */
    private function tipoNoEquipamento(Ap $ap): void
    {
        $equipamento = $ap->equipamento()->first();
        if ($equipamento && (int) $equipamento->tipo_ap_id !== (int) $ap->tipo_ap_id) {
            $equipamento->update(['tipo_ap_id' => $ap->tipo_ap_id]);
        }
    }

    private function dadosFormulario(Predio $predio, Ap $ap): array
    {
        $tipos = TipoAp::with('redes')->orderBy('fabricante')->orderBy('nome')->get();

        // tipos de AP de cada rede
        $tiposPorRede = [];
        foreach ($tipos as $tipo) {
            foreach ($tipo->redes as $rede) {
                $tiposPorRede[$rede->id][] = $tipo->id;
            }
        }

        // equipamentos dessas redes que ainda não são AP (mais o do próprio AP)
        $equipamentos = Equipamento::ativos()->whereIn('rede_id', array_keys($tiposPorRede))
            ->where(fn ($q) => $q->whereDoesntHave('ap')->orWhere('id', $ap->equipamento_id))
            ->get()
            // com tipo de AP no cadastro do equipamento, só esse tipo; sem tipo, os da rede
            ->each(fn ($e) => $e->tipos_ap = $e->tipo_ap_id && $e->id !== $ap->equipamento_id
                ? array_values(array_intersect($tiposPorRede[$e->rede_id] ?? [], [(int) $e->tipo_ap_id]))
                : ($tiposPorRede[$e->rede_id] ?? []))
            ->sortBy('rotulo', SORT_NATURAL)
            ->values();

        return [
            'predio' => $predio,
            'ap' => $ap,
            'tipos' => $tipos,
            'equipamentos' => $equipamentos,
        ];
    }
}
