<?php

namespace App\Support;

use App\Models\Conexao;
use App\Models\Equipamento;
use App\Models\NetworkSwitch;
use App\Models\PatchPanel;
use Illuminate\Validation\ValidationException;

/**
 * Liga o equipamento a uma porta de patch panel ou direto a uma porta de switch.
 *
 * - Patch panel + porta: a porta do switch é a do patch cord (conexoes) dessa porta.
 *   Se vier outra porta de switch, o patch cord passa para ela (ou é criado, se não havia);
 *   switch em branco tira o patch cord dessa porta do patch panel.
 * - Só switch + porta: ligado direto no switch.
 * - Nada: sem ligação.
 *
 * Uma porta recebe um equipamento só, e uma porta de switch com patch cord já "pertence" ao patch panel.
 * Erros saem como ValidationException (campos pp_id, pp_porta, sw_id, sw_porta). Chame dentro de transação.
 */
class Ligacao
{
    public static function aplicar(Equipamento $e, ?int $ppId, ?int $ppPorta, ?int $swId, ?int $swPorta): void
    {
        $erro = fn (string $campo, string $msg) => throw ValidationException::withMessages([$campo => $msg]);

        $pp = $ppId ? PatchPanel::with('rack')->find($ppId) : null;
        $sw = $swId ? NetworkSwitch::with('modeloSwitch', 'rack')->find($swId) : null;
        if ($ppId && !$pp) $erro('pp_id', 'Patch panel não encontrado.');
        if ($swId && !$sw) $erro('sw_id', 'Switch não encontrado.');
        if ($pp && !$ppPorta) $erro('pp_porta', 'Escolha a porta do patch panel.');
        if ($sw && !$swPorta) $erro('sw_porta', 'Escolha a porta do switch.');
        if ($pp && ($ppPorta < 1 || $ppPorta > (int) $pp->qtde_portas)) {
            $erro('pp_porta', "O patch panel {$pp->nome} tem {$pp->qtde_portas} portas.");
        }
        $totalSw = (int) ($sw?->modeloSwitch?->qtde_portas ?: 24);
        if ($sw && ($swPorta < 1 || $swPorta > $totalSw)) {
            $erro('sw_porta', "O switch {$sw->hostname} tem {$totalSw} portas.");
        }

        // a porta do patch panel não pode estar com outro equipamento
        if ($pp) {
            $outro = Equipamento::where('patch_panel_id', $pp->id)->where('porta_patch_panel', $ppPorta)
                ->whereKeyNot($e->id)->first();
            if ($outro) $erro('pp_porta', "A porta {$pp->rotuloPorta($ppPorta)} já está com o equipamento {$outro->rotulo}.");
        }

        if ($pp) {
            $conexao = Conexao::where('patch_panel_id', $pp->id)->where('porta_patch_panel', $ppPorta)->first();

            if (!$sw) {
                // switch em branco: tira o patch cord dessa porta
                $conexao?->delete();
            } elseif (!$conexao || $conexao->network_switch_id !== $sw->id || $conexao->porta_switch !== $swPorta) {
                self::portaSwitchLivre($sw, $swPorta, $e, $conexao, $erro);
                if ($pp->rack?->predio_id && $sw->rack?->predio_id && $pp->rack->predio_id !== $sw->rack->predio_id) {
                    $erro('sw_id', "O switch {$sw->hostname} fica em outro prédio que a porta {$pp->rotuloPorta($ppPorta)}.");
                }
                // move o patch cord para a nova porta do switch (ou cria, se a porta do patch panel não tinha)
                $conexao ??= new Conexao(['patch_panel_id' => $pp->id, 'porta_patch_panel' => $ppPorta]);
                $conexao->network_switch_id = $sw->id;
                $conexao->porta_switch = $swPorta;
                $conexao->user_id = auth()->id();
                $conexao->save();
            }

            $e->patch_panel_id = $pp->id;
            $e->porta_patch_panel = $ppPorta;
            $e->network_switch_id = null;
            $e->porta_switch = null;
        } elseif ($sw) {
            self::portaSwitchLivre($sw, $swPorta, $e, null, $erro);
            $e->patch_panel_id = null;
            $e->porta_patch_panel = null;
            $e->network_switch_id = $sw->id;
            $e->porta_switch = $swPorta;
        } else {
            $e->patch_panel_id = $e->porta_patch_panel = $e->network_switch_id = $e->porta_switch = null;
        }

        if ($e->isDirty(['patch_panel_id', 'porta_patch_panel', 'network_switch_id', 'porta_switch'])) {
            $e->save();
        }
    }

    /**
     * Porta do patch panel com o tipo mapeado no tipo do equipamento (Tipos de equipamento →
     * "Tipo de porta no patch panel"). Devolve: 'aplicado', 'igual', 'sem_vinculo' ou null (nada a fazer).
     */
    public static function aplicarTipoPorta(Equipamento $e): ?string
    {
        if (!$e->patch_panel_id || !$e->porta_patch_panel || !($tipo = $e->tipoPortaMapeado())) {
            return null;
        }
        $vinculos = \App\Models\PatchPanelSala::where('patch_panel_id', $e->patch_panel_id)
            ->where('porta', $e->porta_patch_panel)->get();
        if ($vinculos->isEmpty()) {
            return 'sem_vinculo';   // o tipo entra quando a porta for vinculada a uma sala
        }
        $mudou = false;
        foreach ($vinculos as $v) {   // um a um, para ficar no log
            if ((int) $v->tipo_porta_id !== (int) $tipo) {
                $v->tipo_porta_id = $tipo;
                $v->save();
                $mudou = true;
            }
        }
        return $mudou ? 'aplicado' : 'igual';
    }

    /** A porta do switch não pode ter patch cord (além do que está sendo movido) nem equipamento ligado direto */
    private static function portaSwitchLivre(NetworkSwitch $sw, int $porta, Equipamento $e, ?Conexao $ignorar, callable $erro): void
    {
        $cabo = Conexao::with('patchPanel')->where('network_switch_id', $sw->id)->where('porta_switch', $porta)
            ->when($ignorar?->exists, fn ($q) => $q->whereKeyNot($ignorar->id))->first();
        if ($cabo) {
            $erro('sw_porta', "A porta {$porta} do switch {$sw->hostname} já tem patch cord para a porta {$cabo->rotuloPortaPP()}.");
        }
        $direto = Equipamento::where('network_switch_id', $sw->id)->where('porta_switch', $porta)->whereKeyNot($e->id)->first();
        if ($direto) {
            $erro('sw_porta', "A porta {$porta} do switch {$sw->hostname} já está com o equipamento {$direto->rotulo}.");
        }
    }
}
