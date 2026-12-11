<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class PatchPanelSala extends Pivot implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $table = 'patch_panel_sala';

    // A tabela tem id autoincremento; sem isto, Pivot::create() não devolve o id gerado
    public $incrementing = true;

    protected $fillable = [
        'patch_panel_id',
        'sala_id',
        'porta',
        'user_id',
        'tipo_porta_id',
        'x',
        'y',
        'comentario',
        'tamanho',
        'planta_id',
        'fontsize',
        'label_position',
        'label_dx',
        'label_dy',
        'ancora_icone',
    ];

    protected $casts = [
        'ancora_icone' => 'boolean',
    ];

    public function tipoPorta()
    {
        return $this->belongsTo(TipoPorta::class, 'tipo_porta_id');
    }

    public function patchPanel()
    {
        return $this->belongsTo(PatchPanel::class);
    }

    public function sala()
    {
        return $this->belongsTo(Sala::class);
    }

    public function planta()
    {
        return $this->belongsTo(Planta::class);
    }

    /** Porta no formato TR1-A-2-5 */
    public function getRotuloAttribute(): string
    {
        return $this->patchPanel ? $this->patchPanel->rotuloPorta((int) $this->porta) : "porta {$this->porta}";
    }

    public function rotuloAuditoria(): string
    {
        return 'Ponto ' . $this->rotulo . ($this->sala ? ' → ' . $this->sala->nome : '');
    }
}
