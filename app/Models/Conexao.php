<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Patch cord ligando uma porta de switch a uma porta de patch panel.
 */
class Conexao extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $table = 'conexoes';

    protected $fillable = [
        'network_switch_id',
        'porta_switch',
        'patch_panel_id',
        'porta_patch_panel',
        'user_id',
    ];

    protected $casts = [
        'porta_switch' => 'integer',
        'porta_patch_panel' => 'integer',
    ];

    public function networkSwitch()
    {
        return $this->belongsTo(NetworkSwitch::class);
    }

    public function patchPanel()
    {
        return $this->belongsTo(PatchPanel::class);
    }

    /**
     * Formato usado pelo JavaScript do diagrama do rack.
     */
    public function paraDiagrama(): array
    {
        $this->loadMissing('networkSwitch', 'patchPanel');

        return [
            'id' => $this->id,
            'sw' => $this->network_switch_id,
            'swPorta' => $this->porta_switch,
            'swLabel' => $this->networkSwitch?->hostname,
            'pp' => $this->patch_panel_id,
            'ppPorta' => $this->porta_patch_panel,
            'ppLabel' => $this->patchPanel?->nome,
            'ppRotulo' => $this->rotuloPortaPP(),
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rotuloAuditoria(): string
    {
        return 'Patch cord ' . $this->rotuloPortaPP() . ' ↔ switch ' . ($this->networkSwitch?->hostname ?? '?') . ", porta {$this->porta_switch}";
    }

    /** Porta do patch panel no formato TR1-A-2-5 */
    public function rotuloPortaPP(): string
    {
        return $this->patchPanel ? $this->patchPanel->rotuloPorta((int) $this->porta_patch_panel) : "porta {$this->porta_patch_panel}";
    }
}
