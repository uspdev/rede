<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo de access point, com os parâmetros de rádio usados no mapa de calor.
 */
class TipoAp extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $table = 'tipos_ap';

    protected $fillable = [
        'nome', 'fabricante',
        'potencia_2g', 'potencia_5g',
        'ganho_2g', 'ganho_5g',
        'atenuacao_traseira_2g', 'atenuacao_traseira_5g',
        'sensibilidade_2g', 'sensibilidade_5g',
        'observacao', 'user_id',
    ];

    protected $casts = [
        'potencia_2g' => 'float', 'potencia_5g' => 'float',
        'ganho_2g' => 'float', 'ganho_5g' => 'float',
        'atenuacao_traseira_2g' => 'float', 'atenuacao_traseira_5g' => 'float',
        'sensibilidade_2g' => 'float', 'sensibilidade_5g' => 'float',
    ];

    /**
     * Valores padrão de um novo tipo: RUCKUS R650 (datasheet PA-114143.5-EN, 10/22).
     *  - potência: "Peak Transmit Power (Tx port/chain + Combining gain)" 26 dBm (2,4) / 28 dBm (5)
     *  - ganho: "Antenna Gain (max) up to 3dBi"
     *  - sensibilidade: MCS0 em 20 MHz: -93 dBm (2,4 HT20/HE20) / -98 dBm (5 HE20)
     *  - traseira (AP na parede): não consta no datasheet (BeamFlex+ é quase omni); estimativa
     */
    public const PADRAO_R650 = [
        'nome' => 'R650',
        'fabricante' => 'RUCKUS',
        'potencia_2g' => 26, 'potencia_5g' => 28,
        'ganho_2g' => 3, 'ganho_5g' => 3,
        'atenuacao_traseira_2g' => 6, 'atenuacao_traseira_5g' => 8,
        'sensibilidade_2g' => -93, 'sensibilidade_5g' => -98,
        'observacao' => 'Wi-Fi 6 (802.11ax), 4x4:4 em 5 GHz e 2x2:2 em 2,4 GHz. Valores do datasheet; a perda traseira (montagem na parede) é estimada.',
    ];

    /** Canais de 20 MHz suportados (datasheet: 2,4 GHz 1-13; 5 GHz 36-64, 100-144, 149-165) */
    /** Canal escolhido pelo próprio AP (gravado como 0) */
    public const CANAL_AUTO = 0;
    /** Larguras de canal possíveis em cada faixa, em MHz */
    public const LARGURAS_2G = [20, 40];
    public const LARGURAS_5G = [20, 40, 80, 160];
    public const CANAIS_2G = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13];
    public const CANAIS_5G = [36, 40, 44, 48, 52, 56, 60, 64, 100, 104, 108, 112, 116, 120, 124, 128, 132, 136, 140, 144, 149, 153, 157, 161, 165];

    public function aps()
    {
        return $this->hasMany(Ap::class);
    }

    /** Redes onde ficam os equipamentos (APs) deste tipo */
    public function redes()
    {
        return $this->belongsToMany(Rede::class, 'rede_tipo_ap')->withTimestamps()->orderBy('nome');
    }

    /** Troca as redes do tipo, registrando a mudança no log */
    public function sincronizarRedes(array $ids): void
    {
        $antes = $this->redes()->pluck('nome')->all();
        $this->redes()->sync($ids);
        \App\Support\Auditoria::registrar($this, ['redes' => implode(', ', $antes)], ['redes' => implode(', ', $this->redes()->pluck('nome')->all())]);
    }

    /** Equipamentos das redes deste tipo, que podem ser cadastrados como AP */
    public function equipamentos()
    {
        return Equipamento::ativos()->whereIn('rede_id', \DB::table('rede_tipo_ap')->where('tipo_ap_id', $this->id)->select('rede_id'));
    }

    /** Parâmetros de rádio para o JavaScript do mapa de calor */
    public function paraJs(): array
    {
        return [
            'id' => $this->id,
            'nome' => trim(($this->fabricante ? $this->fabricante . ' ' : '') . $this->nome),
            '2g' => ['potencia' => $this->potencia_2g, 'ganho' => $this->ganho_2g, 'traseira' => $this->atenuacao_traseira_2g, 'sensibilidade' => $this->sensibilidade_2g],
            '5g' => ['potencia' => $this->potencia_5g, 'ganho' => $this->ganho_5g, 'traseira' => $this->atenuacao_traseira_5g, 'sensibilidade' => $this->sensibilidade_5g],
        ];
    }

    public function rotuloAuditoria(): string
    {
        return trim(($this->fabricante ? $this->fabricante . ' ' : '') . $this->nome);
    }
}
