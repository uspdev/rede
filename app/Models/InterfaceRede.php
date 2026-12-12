<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Interface de rede adicional de um equipamento (outro MAC address, com IP fixo numa rede).
 * Ex.: o computador tem a interface principal cabeada (no próprio equipamento) e esta, Wi-Fi.
 * Só vai para o DHCP se o equipamento estiver ativo.
 */
class InterfaceRede extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $table = 'interfaces';

    protected $fillable = ['nome', 'macaddress'];

    protected static function booted(): void
    {
        static::saving(function (InterfaceRede $i) {
            if (!$i->ip || !$i->rede_id) {
                $i->ip = null;
                $i->rede_id = null;
            }
        });
    }

    public function equipamento()
    {
        return $this->belongsTo(Equipamento::class);
    }

    public function rede()
    {
        return $this->belongsTo(Rede::class);
    }

    /** Coloca a interface na rede/IP pedidos (IP vazio = próximo livre). Devolve o motivo, ou null se alocou. */
    public function alocar($redeId, ?string $ip): ?string
    {
        $aloca = \App\Support\NetworkOps::aloca($redeId, $ip, $this->exists && $this->rede_id == $redeId ? $this->ip : null);
        $this->rede_id = $aloca['rede'];
        $this->ip = $aloca['ip'];
        return $aloca['danger'] ?: null;
    }

    public function getRotuloAttribute(): string
    {
        return $this->nome ?: 'interface';
    }

    public function rotuloAuditoria(): string
    {
        return trim(($this->nome ? "{$this->nome} " : '') . "({$this->macaddress})");
    }
}
