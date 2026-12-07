<?php

namespace App\Models;

use App\Support\NetworkOps;
use Illuminate\Database\Eloquent\Model;

/**
 * Configurações chave/valor do DHCP:
 *  - dhcp_global: parâmetros globais do dhcpd.conf (as linhas "option x y;" também vão para o Kea);
 *  - shared_network: shared-networks além da default, separadas por vírgula;
 *  - kea_global: JSON com chaves extras do "Dhcp4" do Kea (ex.: client-classes, option-def).
 */
class Config extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $fillable = ['key', 'value'];

    public const CHAVES = ['dhcp_global', 'shared_network', 'kea_global'];

    public static function valor(string $chave): ?string
    {
        return static::where('key', $chave)->value('value');
    }

    public static function definir(string $chave, ?string $valor): void
    {
        static::updateOrCreate(['key' => $chave], ['value' => $valor]);
    }

    /** shared-networks cadastradas, sempre com a "default" */
    public static function sharedNetworks(): array
    {
        $lista = NetworkOps::lista(static::valor('shared_network'));
        if (!in_array('default', $lista, true)) {
            $lista[] = 'default';
        }
        return $lista;
    }
}
