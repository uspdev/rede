<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Rede IPv4 (subnet) onde os equipamentos recebem IP fixo pelo DHCP.
 */
class Rede extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;


    protected $fillable = [
        'nome', 'iprede', 'cidr', 'gateway', 'vlan',
        'dns', 'ntp', 'netbios', 'ad_domain',
        'shared_network', 'dhcpd_subnet_options', 'kea_subnet_options', 'active_dhcp',
        'user_id',
    ];

    protected $casts = [
        'cidr' => 'integer',
        'vlan' => 'integer',
        'active_dhcp' => 'boolean',
    ];

    public function equipamentos()
    {
        return $this->hasMany(Equipamento::class);
    }

    /** Usuários (não admin) que administram os equipamentos desta rede */
    public function administradores()
    {
        return $this->belongsToMany(User::class, 'rede_user')->withTimestamps()->orderBy('name');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getRotuloAttribute(): string
    {
        return "{$this->nome} | {$this->iprede}/{$this->cidr}";
    }
}
