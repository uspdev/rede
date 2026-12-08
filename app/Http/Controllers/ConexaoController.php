<?php

namespace App\Http\Controllers;

use App\Models\Conexao;
use App\Models\NetworkSwitch;
use App\Models\PatchPanel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ConexaoController extends Controller
{
    public function store(Request $request)
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'network_switch_id' => 'required|integer|exists:network_switches,id',
            'porta_switch' => 'required|integer|min:1',
            'patch_panel_id' => 'required|integer|exists:patch_panels,id',
            'porta_patch_panel' => 'required|integer|min:1',
        ]);

        $switch = NetworkSwitch::with('modeloSwitch')->findOrFail($data['network_switch_id']);
        $patchPanel = PatchPanel::findOrFail($data['patch_panel_id']);

        $totalSwitch = (int) ($switch->modeloSwitch?->qtde_portas ?: 24);
        if ($data['porta_switch'] > $totalSwitch) {
            return response()->json(['message' => "O switch {$switch->hostname} tem apenas {$totalSwitch} portas."], 422);
        }
        if ($data['porta_patch_panel'] > $patchPanel->qtde_portas) {
            return response()->json(['message' => "O patch panel {$patchPanel->nome} tem apenas {$patchPanel->qtde_portas} portas."], 422);
        }

        $ocupadaSwitch = Conexao::where('network_switch_id', $switch->id)
            ->where('porta_switch', $data['porta_switch'])->exists();
        if ($ocupadaSwitch) {
            return response()->json(['message' => "A porta {$data['porta_switch']} de {$switch->hostname} já está conectada."], 422);
        }

        $ocupadaPP = Conexao::where('patch_panel_id', $patchPanel->id)
            ->where('porta_patch_panel', $data['porta_patch_panel'])->exists();
        if ($ocupadaPP) {
            return response()->json(['message' => "A porta {$patchPanel->rotuloPorta((int) $data['porta_patch_panel'])} já está conectada."], 422);
        }

        // porta do switch com equipamento ligado direto não recebe patch cord
        $direto = \App\Models\Equipamento::where('network_switch_id', $switch->id)->where('porta_switch', $data['porta_switch'])->first();
        if ($direto) {
            return response()->json(['message' => "A porta {$data['porta_switch']} de {$switch->hostname} está com o equipamento {$direto->rotulo} ligado direto."], 422);
        }

        $conexao = Conexao::create($data + ['user_id' => auth()->id()]);

        return response()->json(['success' => true, 'conexao' => $conexao->paraDiagrama()], 201);
    }

    public function destroy(Conexao $conexao)
    {
        Gate::authorize('admin');

        $conexao->delete();

        return response()->json(['success' => true]);
    }
}
