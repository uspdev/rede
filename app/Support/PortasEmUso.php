<?php

namespace App\Support;

use App\Models\Conexao;
use App\Models\NetworkSwitch;
use App\Models\ModeloSwitch;
use App\Models\PatchPanel;
use App\Models\PatchPanelSala;

/**
 * Descobre a maior porta em uso, para não deixar diminuir a quantidade de portas
 * abaixo dela (ex.: 24 portas com a 22 vinculada → pode ir para 22 ou 23, não para 12).
 *
 * Cada método devolve ['porta' => int, 'motivo' => string] ou null se nenhuma porta estiver em uso.
 */
class PortasEmUso
{
    /** Patch panel: vínculo com sala/ambiente ou patch cord para switch. */
    public static function patchPanel(PatchPanel $patchPanel): ?array
    {
        $vinculo = PatchPanelSala::with('sala')
            ->where('patch_panel_id', $patchPanel->id)
            ->orderByDesc('porta')
            ->first();
        $conexao = Conexao::with('networkSwitch')
            ->where('patch_panel_id', $patchPanel->id)
            ->orderByDesc('porta_patch_panel')
            ->first();

        $candidatos = array_filter([
            $vinculo ? ['porta' => (int) $vinculo->porta, 'motivo' => 'vinculada à sala/ambiente ' . ($vinculo->sala?->nome ?? '?')] : null,
            $conexao ? ['porta' => (int) $conexao->porta_patch_panel, 'motivo' => 'com patch cord para o switch ' . ($conexao->networkSwitch?->hostname ?? '?') . ' porta ' . $conexao->porta_switch] : null,
            self::equipamento('patch_panel_id', $patchPanel->id, 'porta_patch_panel'),
        ]);

        return $candidatos ? collect($candidatos)->sortByDesc('porta')->first() : null;
    }

    /** Switch: patch cord para patch panel. (Tipo de porta não bloqueia.) */
    public static function switch(NetworkSwitch $switch): ?array
    {
        $conexao = Conexao::with('patchPanel')
            ->where('network_switch_id', $switch->id)
            ->orderByDesc('porta_switch')
            ->first();

        $candidatos = array_filter([
            $conexao ? [
                'porta' => (int) $conexao->porta_switch,
                'motivo' => 'com patch cord para a porta ' . $conexao->rotuloPortaPP(),
            ] : null,
            self::equipamento('network_switch_id', $switch->id, 'porta_switch'),
        ]);

        return $candidatos ? collect($candidatos)->sortByDesc('porta')->first() : null;
    }

    /** Equipamento ligado na maior porta (do patch panel ou direto no switch) */
    private static function equipamento(string $coluna, int $id, string $colunaPorta): ?array
    {
        $e = \App\Models\Equipamento::where($coluna, $id)->orderByDesc($colunaPorta)->first();
        return $e ? ['porta' => (int) $e->{$colunaPorta}, 'motivo' => 'está com o equipamento ' . $e->rotulo] : null;
    }

    /** Modelo de switch: a maior porta em uso entre todos os switches desse modelo. */
    public static function modelo(ModeloSwitch $modelo): ?array
    {
        $ids = $modelo->networkSwitches()->pluck('id');
        $conexao = Conexao::with('networkSwitch', 'patchPanel')
            ->whereIn('network_switch_id', $ids)
            ->orderByDesc('porta_switch')
            ->first();
        $e = \App\Models\Equipamento::with('switchLigado')->whereIn('network_switch_id', $ids)->orderByDesc('porta_switch')->first();

        $candidatos = array_filter([
            $conexao ? [
                'porta' => (int) $conexao->porta_switch,
                'motivo' => 'do switch ' . ($conexao->networkSwitch?->hostname ?? '?') . ' está com patch cord para a porta ' . $conexao->rotuloPortaPP(),
            ] : null,
            $e ? ['porta' => (int) $e->porta_switch, 'motivo' => 'do switch ' . ($e->switchLigado?->hostname ?? '?') . ' está com o equipamento ' . $e->rotulo] : null,
        ]);

        return $candidatos ? collect($candidatos)->sortByDesc('porta')->first() : null;
    }
}
