<?php

namespace App\Http\Controllers;

use App\Http\Requests\TipoEquipamentoRequest;
use App\Models\TipoEquipamento;
use Illuminate\Support\Facades\Gate;

class TipoEquipamentoController extends Controller
{
    public function index()
    {
        Gate::authorize('admin');
        return view('tipos-equipamento.index', [
            'tipos' => TipoEquipamento::with('tipoPorta')->withCount('equipamentos')->orderBy('nome')->get(),
        ]);
    }

    public function create()
    {
        Gate::authorize('admin');
        return view('tipos-equipamento.form', ['tipo' => new TipoEquipamento(), 'tiposPorta' => \App\Models\TipoPorta::orderBy('nome')->get()]);
    }

    public function store(TipoEquipamentoRequest $request)
    {
        Gate::authorize('admin');
        TipoEquipamento::create($request->validated() + ['user_id' => auth()->id()]);
        session()->flash('alert-success', 'Tipo de equipamento criado com sucesso!');
        return redirect()->route('tipos-equipamento.index');
    }

    public function edit(TipoEquipamento $tipoEquipamento)
    {
        Gate::authorize('admin');
        return view('tipos-equipamento.form', ['tipo' => $tipoEquipamento, 'tiposPorta' => \App\Models\TipoPorta::orderBy('nome')->get()]);
    }

    public function update(TipoEquipamentoRequest $request, TipoEquipamento $tipoEquipamento)
    {
        Gate::authorize('admin');
        $tipoEquipamento->update($request->validated() + ['user_id' => auth()->id()]);
        session()->flash('alert-success', 'Tipo de equipamento atualizado com sucesso!');
        return redirect()->route('tipos-equipamento.index');
    }

    public function destroy(TipoEquipamento $tipoEquipamento)
    {
        Gate::authorize('admin');
        if ($tipoEquipamento->equipamentos()->exists()) {
            session()->flash('alert-danger', 'Este tipo não pode ser removido: há equipamentos com ele.');
        } else {
            $tipoEquipamento->delete();
            session()->flash('alert-success', 'Tipo de equipamento removido com sucesso!');
        }
        return redirect()->route('tipos-equipamento.index');
    }
}
