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
        'dhcpd_subnet_options', 'kea_subnet_options', 'active_dhcp', 'mac_authentication',
        'user_id',
    ];

    protected $casts = [
        'cidr' => 'integer',
        'vlan' => 'integer',
        'active_dhcp' => 'boolean',
        'mac_authentication' => 'boolean',
    ];

    public function equipamentos()
    {
        return $this->hasMany(Equipamento::class);
    }

    /** Interfaces adicionais de equipamentos (ex.: Wi-Fi) que têm IP nesta rede */
    public function interfaces()
    {
        return $this->hasMany(InterfaceRede::class);
    }

    /** IPs em uso na rede: dos equipamentos e das interfaces adicionais */
    public function ipsOcupados(): array
    {
        return array_merge(
            $this->equipamentos()->whereNotNull('ip')->pluck('ip')->all(),
            $this->interfaces()->whereNotNull('ip')->pluck('ip')->all(),
        );
    }

    /** Quem está com o IP na rede: o equipamento ou a interface adicional (com o equipamento) */
    public function ocupanteDoIp(string $ip, ?int $ignorarEquipamento = null, ?int $ignorarInterface = null): Equipamento|InterfaceRede|null
    {
        return $this->equipamentos()->where('ip', $ip)
                ->when($ignorarEquipamento, fn ($q) => $q->whereKeyNot($ignorarEquipamento))->first()
            ?? $this->interfaces()->with('equipamento')->where('ip', $ip)
                ->when($ignorarInterface, fn ($q) => $q->whereKeyNot($ignorarInterface))->first();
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
