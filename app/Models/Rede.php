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
        'dhcpd_subnet_options', 'kea_subnet_options', 'active_dhcp',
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

    /** Prédios atendidos por esta rede (nenhum, um ou vários) */
    public function predios()
    {
        return $this->belongsToMany(Predio::class)->withTimestamps()->orderBy('nome');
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
