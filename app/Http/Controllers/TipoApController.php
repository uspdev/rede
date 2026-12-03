<?php

namespace App\Http\Controllers;

use App\Http\Requests\TipoApRequest;
use App\Models\TipoAp;
use Illuminate\Support\Facades\Gate;

class TipoApController extends Controller
{
    public function index()
    {
        Gate::authorize('admin');
        return view('tipos-ap.index', [
            'tipos' => TipoAp::withCount('aps')->orderBy('fabricante')->orderBy('nome')->get(),
        ]);
    }

    public function create()
    {
        Gate::authorize('admin');
        // novo tipo já vem com os parâmetros do RUCKUS R650
        return view('tipos-ap.form', ['tipo' => new TipoAp(TipoAp::PADRAO_R650)]);
    }

    public function store(TipoApRequest $request)
    {
        Gate::authorize('admin');
        TipoAp::create($request->validated() + ['user_id' => auth()->id()]);
        session()->flash('alert-success', 'Tipo de AP cadastrado com sucesso!');
        return redirect()->route('tipos-ap.index');
    }

    public function edit(TipoAp $tipoAp)
    {
        Gate::authorize('admin');
        return view('tipos-ap.form', ['tipo' => $tipoAp]);
    }

    public function update(TipoApRequest $request, TipoAp $tipoAp)
    {
        Gate::authorize('admin');
        $tipoAp->update($request->validated() + ['user_id' => auth()->id()]);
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
