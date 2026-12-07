<?php

namespace App\Models;

use App\Support\NetworkOps;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Equipamento identificado pelo MAC address, com IP fixo numa rede (DHCP).
 */
class Equipamento extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'patrimonio', 'descricao', 'macaddress', 'local', 'vencimento',
        'user_id',
    ];

    protected $casts = [
        'vencimento' => 'date',
    ];

    public function rede()
    {
        return $this->belongsTo(Rede::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function files()
    {
        return $this->hasMany(File::class);
    }

    /**
     * Coloca o equipamento na rede/IP pedidos (IP vazio = próximo livre).
     * Se não for possível, fica sem rede e sem IP. Devolve o motivo, ou null se alocou.
     */
    public function alocar($redeId, ?string $ip): ?string
    {
        $aloca = NetworkOps::aloca($redeId, $ip, $this->exists && $this->rede_id == $redeId ? $this->ip : null);
        $this->rede_id = $aloca['rede'];
        $this->ip = $aloca['ip'];
        return $aloca['danger'] ?: null;
    }

    public function ap()
    {
        return $this->hasOne(Ap::class);
    }

    /** Patrimônio ou, sem patrimônio, o MAC */
    public function getRotuloAttribute(): string
    {
        return $this->patrimonio ?: $this->macaddress;
    }

    public function getVencidoAttribute(): bool
    {
        return $this->vencimento && $this->vencimento->isPast();
    }
}
