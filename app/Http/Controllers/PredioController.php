<?php

namespace App\Http\Controllers;

use App\Models\Predio;
use App\Http\Requests\PredioRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PredioController extends Controller
{
    public function index()
    {
        Gate::authorize('admin');
        // Total de portas físicas dos patch panels de cada prédio (prédio do rack)
        $totais = DB::table('patch_panels')
            ->join('racks', 'racks.id', '=', 'patch_panels.rack_id')
            ->groupBy('racks.predio_id')
            ->selectRaw('racks.predio_id, SUM(patch_panels.qtde_portas) as total')
            ->pluck('total', 'predio_id');

        // Portas de patch panel marcadas em alguma planta
        $naPlanta = DB::table('patch_panel_sala')
            ->join('patch_panels', 'patch_panels.id', '=', 'patch_panel_sala.patch_panel_id')
            ->join('racks', 'racks.id', '=', 'patch_panels.rack_id')
            ->whereNotNull('patch_panel_sala.planta_id')
            ->groupBy('racks.predio_id')
            ->selectRaw('racks.predio_id, COUNT(DISTINCT patch_panel_sala.patch_panel_id, patch_panel_sala.porta) as qtd')
            ->pluck('qtd', 'predio_id');

        return view('predios.index',[
            'predios' => Predio::withCount(['salas', 'plantas', 'telecomRooms', 'aps', 'relatoriosObra'])
                ->orderBy('nome')
                ->get()
                ->each(function ($predio) use ($totais, $naPlanta) {
                    $predio->portas_total = (int) ($totais[$predio->id] ?? 0);
                    $predio->portas_na_planta = (int) ($naPlanta[$predio->id] ?? 0);
                }),
        ]);
    }

    public function create()
    {
        Gate::authorize('admin');
        return view('predios.create');
    }

    public function store(PredioRequest $request)
    {
        Gate::authorize('admin');
        Predio::create($request->validated() + ['user_id' => auth()->id()]);
        session()->flash('alert-success', 'Prédio criado com sucesso!');
        return redirect()->route('predios.index');
    }

    public function show(Predio $predio)
    {
        Gate::authorize('admin');
        return view('predios.show', [
            'predio' => $predio->loadCount(['salas', 'plantas', 'telecomRooms', 'racks', 'aps']),
        ]);
    }

    /** Só as TRs do prédio e os racks de cada uma */
    public function trs(Predio $predio)
    {
        Gate::authorize('admin');
        return view('predios.trs', [
            'predio' => $predio,
            'trs' => $predio->telecomRooms()
                ->with(['racks' => fn ($q) => $q->withCount('networkSwitches', 'patchPanels')->orderBy('nome')])
                ->orderBy('nome')
                ->get(),
            // racks que (ainda) não estão em nenhuma TR
            'racksSemTr' => $predio->racks()->whereNull('telecom_room_id')->orderBy('nome')->get(),
        ]);
    }

    /** Só as salas do prédio */
    public function salas(Predio $predio)
    {
        Gate::authorize('admin');
        return view('predios.salas', [
            'predio' => $predio,
            'salas' => $predio->salas()->with('planta:id,name')->withCount('patchPanels')->orderBy('nome')->get(),
        ]);
    }

    public function edit(Predio $predio)
    {
        Gate::authorize('admin');
        return view('predios.edit', ['predio' => $predio]);
    }

    public function update(PredioRequest $request, Predio $predio)
    {
        Gate::authorize('admin');
        $predio->update($request->validated() + ['user_id' => auth()->id()]);
        session()->flash('alert-success', 'Prédio atualizado com sucesso!');
        return redirect()->route('predios.index');
    }

    public function destroy(Predio $predio)
    {
        Gate::authorize('admin');

        if ($predio->plantas->count()) {
            session()->flash('alert-danger', 'Prédio não deletado, pois possui plantas cadastradas!');
            return back();
        }

        if($predio->salas->isEmpty() && $predio->racks->isEmpty() && $predio->telecomRooms->isEmpty()) {
            $predio->delete();
            session()->flash('alert-success', 'Prédio removido com sucesso!');
        } else {
            session()->flash('alert-danger', 'Prédio não deletado, pois possui salas/ambientes, Telecommunications Rooms ou racks cadastrados!');
        }
        return redirect()->route('predios.index');
    }
}
