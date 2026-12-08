<?php

namespace App\Http\Controllers;

use App\Http\Requests\TipoApRequest;
use App\Models\Ap;
use App\Models\Rede;
use App\Models\TipoAp;
use Illuminate\Support\Facades\Gate;

class TipoApController extends Controller
{
    public function index()
    {
        Gate::authorize('admin');
        $tipos = TipoAp::with('redes')->orderBy('fabricante')->orderBy('nome')->get();
        // equipamentos ativos nas redes do tipo e, deles, quantos já são AP posicionado num prédio
        foreach ($tipos as $tipo) {
            $tipo->total_redes = $tipo->equipamentos()->count();
            $tipo->total_alocados = $tipo->equipamentos()->whereHas('ap', fn ($q) => $q->whereNotNull('predio_id'))->count();
        }
        $todos = \App\Models\Equipamento::ativos()->whereIn('rede_id', \DB::table('rede_tipo_ap')->select('rede_id'));
        return view('tipos-ap.index', [
            'tipos' => $tipos,
            // total sem contar duas vezes os equipamentos de uma rede que esteja em mais de um tipo
            'somaRedes' => (clone $todos)->count(),
            'somaAlocados' => (clone $todos)->whereHas('ap', fn ($q) => $q->whereNotNull('predio_id'))->count(),
        ]);
    }

    public function create()
    {
        Gate::authorize('admin');
        // novo tipo já vem com os parâmetros do RUCKUS R650
        return view('tipos-ap.form', ['tipo' => new TipoAp(TipoAp::PADRAO_R650), 'redes' => Rede::orderBy('nome')->get()]);
    }

    public function store(TipoApRequest $request)
    {
        Gate::authorize('admin');
        $tipo = TipoAp::create($request->safe()->except('redes') + ['user_id' => auth()->id()]);
        $tipo->sincronizarRedes($request->validated('redes') ?? []);
        session()->flash('alert-success', 'Tipo de AP cadastrado com sucesso!');
        return redirect()->route('tipos-ap.index');
    }

    public function edit(TipoAp $tipoAp)
    {
        Gate::authorize('admin');
        return view('tipos-ap.form', ['tipo' => $tipoAp->load('redes'), 'redes' => Rede::orderBy('nome')->get()]);
    }

    /**
     * Equipamentos das redes do tipo: os que já são AP (prédio e planta) e os que faltam cadastrar.
     */
    public function show(TipoAp $tipoAp)
    {
        Gate::authorize('admin');

        // equipamentos das redes do tipo cujo tipo de AP cadastrado é este (ou ainda nenhum)
        $equipamentos = $tipoAp->equipamentos()
            ->where(fn ($q) => $q->whereNull('tipo_ap_id')->orWhere('tipo_ap_id', $tipoAp->id))
            ->with('rede', 'ap.predio', 'ap.planta', 'ap.tipo')
            ->get()
            ->sortBy([fn ($a, $b) => (bool) $a->ap <=> (bool) $b->ap, fn ($a, $b) => strnatcmp($a->rotulo, $b->rotulo)])
            ->values();

        return view('tipos-ap.show', [
            'tipo' => $tipoAp->load('redes'),
            'equipamentos' => $equipamentos,
            // APs deste tipo cujo equipamento não está mais nas redes do tipo
            'apsForaDasRedes' => $tipoAp->aps()->with('equipamento.rede', 'predio', 'planta')
                ->whereNotIn('equipamento_id', $equipamentos->pluck('id'))->get(),
        ]);
    }

    public function update(TipoApRequest $request, TipoAp $tipoAp)
    {
        Gate::authorize('admin');
        $tipoAp->update($request->safe()->except('redes') + ['user_id' => auth()->id()]);
        $tipoAp->sincronizarRedes($request->validated('redes') ?? []);
        session()->flash('alert-success', 'Tipo de AP atualizado com sucesso!');
        return redirect()->route('tipos-ap.index');
    }

    public function destroy(TipoAp $tipoAp)
    {
        Gate::authorize('admin');
        if ($tipoAp->aps()->exists()) {
            session()->flash('alert-danger', 'Tipo de AP não pode ser removido: existem APs desse tipo.');
        } else {
            $tipoAp->delete();
            session()->flash('alert-success', 'Tipo de AP removido com sucesso!');
        }
        return redirect()->route('tipos-ap.index');
    }
}
