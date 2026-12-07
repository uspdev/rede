<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Access point do prédio. O AP é um equipamento (MAC/IP) de uma das redes do seu tipo;
 * aqui ficam o prédio, a posição na planta, a instalação e o rádio.
 */
class Ap extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $table = 'aps';

    public const MONTAGENS = ['teto' => 'Teto (irradiando para baixo)', 'parede' => 'Parede (vertical)'];
    public const AJUSTES_POTENCIA = [0 => 'Máxima', -3 => '−3 dB (metade)', -6 => '−6 dB', -9 => '−9 dB', -12 => '−12 dB', -15 => '−15 dB'];

    protected $fillable = [
        'equipamento_id', 'tipo_ap_id', 'predio_id',
        'planta_id', 'x', 'y', 'montagem', 'azimute', 'altura',
        'canal_2g', 'canal_5g', 'largura_2g', 'largura_5g', 'ajuste_potencia',
        'comentario', 'user_id',
    ];

    protected $casts = [
        'x' => 'float', 'y' => 'float', 'altura' => 'float', 'ajuste_potencia' => 'float',
        'azimute' => 'integer', 'canal_2g' => 'integer', 'canal_5g' => 'integer',
        'largura_2g' => 'integer', 'largura_5g' => 'integer',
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

    public function equipamento()
    {
        return $this->belongsTo(Equipamento::class);
    }

    /** Nome de exibição: o patrimônio do equipamento ou, sem patrimônio, o MAC */
    public function getNomeAttribute(): string
    {
        return $this->equipamento?->rotulo ?? 'AP #' . $this->id;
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
            'patrimonio' => $this->equipamento?->patrimonio,
            'mac' => $this->equipamento?->macaddress,
            'ip' => $this->equipamento?->ip,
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

    public function rotuloAuditoria(): string
    {
        return 'AP ' . $this->nome;
    }
}
