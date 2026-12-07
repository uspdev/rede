<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Configurações chave/valor do DHCP:
 *  - dhcp_global: parâmetros globais do dhcpd.conf (só do dhcpd);
 *  - kea_global: JSON com as chaves globais do "Dhcp4" do Kea (só do Kea).
 */
class Config extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $fillable = ['key', 'value'];

    public const CHAVES = ['dhcp_global', 'kea_global'];

    public static function valor(string $chave): ?string
    {
        return static::where('key', $chave)->value('value');
    }

    public static function definir(string $chave, ?string $valor): void
    {
        static::updateOrCreate(['key' => $chave], ['value' => $valor]);
    }
}
