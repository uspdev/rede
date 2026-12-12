<?php

namespace App\Http\Controllers;

use App\Http\Requests\InterfaceRedeRequest;
use App\Models\Equipamento;
use App\Models\InterfaceRede;
use Illuminate\Support\Facades\Gate;

/**
 * Interfaces de rede adicionais de um equipamento (ex.: Wi-Fi de um computador cabeado).
 * Quem pode alterar o equipamento pode mexer nas interfaces dele.
 */
class InterfaceRedeController extends Controller
{
    public function store(InterfaceRedeRequest $request, Equipamento $equipamento)
    {
        Gate::authorize('update', $equipamento);
        if (!$equipamento->ativo) {
            return back()->withErrors(['interface' => 'Ative o equipamento antes de adicionar interfaces.'], 'interface')->withInput();
        }
        $dados = $request->validated();
        $interface = new InterfaceRede($dados);
        $interface->equipamento()->associate($equipamento);
        if ($aviso = $interface->alocar($dados['rede_id'], $dados['ip'] ?? null)) {
            return back()->withErrors(['ip' => $aviso], 'interface')->withInput();
        }
        $interface->save();
        $equipamento->touch();   // data do DHCP
        session()->flash('alert-success', "Interface {$interface->macaddress} adicionada com o IP {$interface->ip}.");
        return redirect()->route('equipamentos.show', $equipamento);
    }

    public function update(InterfaceRedeRequest $request, InterfaceRede $interface)
    {
        $equipamento = $interface->equipamento;
        Gate::authorize('update', $equipamento);
        $dados = $request->validated();
        $interface->fill($dados);
        if ($aviso = $interface->alocar($dados['rede_id'], $dados['ip'] ?? null)) {
            return back()->withErrors(['ip' => $aviso], 'interface' . $interface->id)->withInput();
        }
        $interface->save();
        session()->flash('alert-success', "Interface {$interface->macaddress} atualizada.");
        return redirect()->route('equipamentos.show', $equipamento);
    }

    public function destroy(InterfaceRede $interface)
    {
        $equipamento = $interface->equipamento;
        Gate::authorize('update', $equipamento);
        $interface->delete();
        $equipamento->touch();   // data do DHCP
        session()->flash('alert-success', "Interface {$interface->macaddress} removida: o IP {$interface->ip} ficou livre.");
        return redirect()->route('equipamentos.show', $equipamento);
    }
}
