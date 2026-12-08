<?php

namespace App\Http\Controllers;

use App\Models\ModeloSwitch;
use App\Models\Rede;
use App\Http\Requests\ModeloSwitchRequest;
use Illuminate\Support\Facades\Gate;

class ModeloSwitchController extends Controller
{
    public function index()
    {
        Gate::authorize('admin');
        // equipamentos ativos nas redes de algum modelo e, deles, quantos já são switch
        $nasRedes = \App\Models\Equipamento::ativos()->whereIn('rede_id', \DB::table('rede_modelo_switch')->select('rede_id'));
        return view('modelo-switches.index', [
            'nasRedes' => (clone $nasRedes)->count(),
            'jaSwitches' => (clone $nasRedes)->whereHas('networkSwitch')->count(),
            'modelos' => ModeloSwitch::with('redes')->withCount('networkSwitches')->orderBy('fabricante')->orderBy('nome')->get(),
        ]);
    }

    /** Equipamentos ativos nas redes dos switches que ainda não foram cadastrados como switch num rack */
    public function pendentes()
    {
        Gate::authorize('admin');
        $modelos = ModeloSwitch::with('redes')->orderBy('fabricante')->orderBy('nome')->get();

        return view('modelo-switches.pendentes', [
            'equipamentos' => \App\Models\Equipamento::ativos()
                ->whereIn('rede_id', \DB::table('rede_modelo_switch')->select('rede_id'))
                ->whereDoesntHave('networkSwitch')
                ->with('rede')->get()
                ->sortBy(fn ($e) => $e->rotulo, SORT_NATURAL)->values(),
            'modelos' => $modelos,
            // rede => modelos que usam a rede, para o select de cada linha
            'modelosPorRede' => $modelos->flatMap(fn ($m) => $m->redes->map(fn ($r) => [$r->id, $m]))
                ->groupBy(0)->map(fn ($l) => $l->pluck(1)),
            'racks' => \App\Models\Rack::with('telecomRoom', 'predio')->get()
                ->sortBy(fn ($r) => [$r->predio?->nome, $r->telecomRoom?->nome, $r->nome])->values(),
        ]);
    }

    public function create()
    {
        Gate::authorize('admin');
        return view('modelo-switches.create', ['redes' => Rede::orderBy('nome')->get()]);
    }

    public function store(ModeloSwitchRequest $request)
    {
        Gate::authorize('admin');
        $modelo = ModeloSwitch::create($request->safe()->except('redes') + ['user_id' => auth()->id()]);
        $modelo->sincronizarRedes($request->validated('redes') ?? []);
        session()->flash('alert-success', 'Modelo cadastrado com sucesso!');
        return redirect('/modelo-switches');
    }

    public function show(ModeloSwitch $modeloSwitch)
    {
        Gate::authorize('admin');
        $switches = $modeloSwitch->networkSwitches()->with('rack.telecomRoom', 'rack.predio', 'equipamento.rede')->get()
            ->sortBy(fn ($s) => [$s->rack?->predio?->nome, $s->rack?->telecomRoom?->nome, $s->rack?->nome, $s->ordem])->values();

        return view('modelo-switches.show', [
            'modelo' => $modeloSwitch->load('redes'),
            'switches' => $switches,
            // equipamentos das redes do modelo que ainda não são switch de nenhum modelo
            'semSwitch' => $modeloSwitch->equipamentos()->whereDoesntHave('networkSwitch')
                ->where(fn ($q) => $q->whereNull('modelo_switch_id')->orWhere('modelo_switch_id', $modeloSwitch->id))
                ->with('rede')->get()
                ->sortBy(fn ($e) => $e->rotulo, SORT_NATURAL)->values(),
            'redesIds' => $modeloSwitch->redes->pluck('id'),
        ]);
    }

    public function edit(ModeloSwitch $modeloSwitch)
    {
        Gate::authorize('admin');
        return view('modelo-switches.edit', [
            'modelo' => $modeloSwitch->load('redes'),
            'emUso' => \App\Support\PortasEmUso::modelo($modeloSwitch),
            'redes' => Rede::orderBy('nome')->get(),
        ]);
    }

    public function update(ModeloSwitchRequest $request, ModeloSwitch $modeloSwitch)
    {
        Gate::authorize('admin');
        $modeloSwitch->update($request->safe()->except('redes') + ['user_id' => auth()->id()]);
        $modeloSwitch->sincronizarRedes($request->validated('redes') ?? []);
        session()->flash('alert-success', 'Modelo atualizado com sucesso!');
        return redirect('/modelo-switches');
    }

    public function destroy(ModeloSwitch $modeloSwitch)
    {
        Gate::authorize('admin');

        if ($modeloSwitch->networkSwitches()->count() > 0) {
            session()->flash('alert-danger', 'Não é possível remover: existem switches usando este modelo.');
            return back();
        }

        $modeloSwitch->delete();
        session()->flash('alert-success', 'Modelo removido com sucesso!');
        return redirect('/modelo-switches');
    }
}
