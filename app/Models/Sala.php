<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sala extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $fillable = [
        'nome',
        'descricao',
        'predio_id',
        'user_id',
        'planta_id',
        'x',
        'y',
        'fontsize',
        'label_position',
        'label_dx',
        'label_dy',
        'ancora_icone',
    ];

    protected $casts = [
        'ancora_icone' => 'boolean',
    ];

    public function predio()
    {
        return $this->belongsTo(Predio::class);
    }

    public function patchPanels()
    {
        return $this->belongsToMany(PatchPanel::class)
                ->using(PatchPanelSala::class)
                ->withPivot('porta','user_id','tipo_porta_id')
                ->withTimestamps();
    }

    public function tipoPortas()
    {
        return $this->belongsToMany(TipoPorta::class, 'patch_panel_sala', 'sala_id', 'tipo_porta_id')
                ->withPivot('porta', 'patch_panel_id')
                ->withTimestamps();
    }

    public function planta()
    {
        return $this->belongsTo(Planta::class);
    }

    public function rotuloAuditoria(): string
    {
        return $this->nome . ($this->predio ? ' (' . $this->predio->nome . ')' : '');
    }
}
