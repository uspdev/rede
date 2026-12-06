<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Access point do prédio: cabeamento (porta do patch panel e do switch), canais e posição na planta.
 */
class Ap extends Model
{
    protected $table = 'aps';

    public const MONTAGENS = ['teto' => 'Teto (irradiando para baixo)', 'parede' => 'Parede (vertical)'];
    public const AJUSTES_POTENCIA = [0 => 'Máxima', -3 => '−3 dB (metade)', -6 => '−6 dB', -9 => '−9 dB', -12 => '−12 dB', -15 => '−15 dB'];

    protected $fillable = [
        'nome', 'patrimonio', 'tipo_ap_id', 'predio_id',
        'planta_id', 'x', 'y', 'montagem', 'azimute', 'altura',
        'canal_2g', 'canal_5g', 'largura_2g', 'largura_5g', 'ajuste_potencia',
        'patch_panel_id', 'porta_patch_panel', 'network_switch_id', 'porta_switch',
        'comentario', 'user_id',
    ];

    protected $casts = [
        'x' => 'float', 'y' => 'float', 'altura' => 'float', 'ajuste_potencia' => 'float',
        'azimute' => 'integer', 'canal_2g' => 'integer', 'canal_5g' => 'integer',
        'largura_2g' => 'integer', 'largura_5g' => 'integer',
        'porta_patch_panel' => 'integer', 'porta_switch' => 'integer',
    ];

    public function tipo()
    {
        return $this->belongsTo(TipoAp::class, 'tipo_ap_id');
    }

    public function predio()
    {
        return $this->belongsTo(Predio::class);
    }

    public function planta()
    {
        return $this->belongsTo(Planta::class);
    }

    public function patchPanel()
    {
        return $this->belongsTo(PatchPanel::class);
    }

    public function networkSwitch()
    {
        return $this->belongsTo(NetworkSwitch::class);
    }

    public function posicionado(): bool
    {
        return $this->planta_id && $this->x !== null && $this->y !== null;
    }

    /** Dados para o JavaScript do mapa de calor */
    public function paraJs(): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'patrimonio' => $this->patrimonio,
            'tipo' => $this->tipo_ap_id,
            'planta' => $this->planta_id,
            'x' => $this->x,
            'y' => $this->y,
            'montagem' => $this->montagem,
            'azimute' => $this->azimute,
            'altura' => $this->altura,
            'canal_2g' => $this->canal_2g,
            'canal_5g' => $this->canal_5g,
            'largura_2g' => $this->largura_2g,
            'largura_5g' => $this->largura_5g,
            'ajuste' => $this->ajuste_potencia,
        ];
    }
}
