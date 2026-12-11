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

    protected static function booted(): void
    {
        // porta vinculada sem tipo: se já há um equipamento ligado nela, usa o tipo mapeado no tipo do equipamento
        static::creating(function (PatchPanelSala $v) {
            if ($v->tipo_porta_id || !$v->patch_panel_id || !$v->porta) {
                return;
            }
            $e = Equipamento::where('patch_panel_id', $v->patch_panel_id)->where('porta_patch_panel', $v->porta)->first();
            if ($e && ($tipo = $e->tipoPortaMapeado())) {
                $v->tipo_porta_id = $tipo;
            }
        });
    }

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
