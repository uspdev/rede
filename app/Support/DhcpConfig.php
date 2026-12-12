<?php

namespace App\Support;

use App\Models\Config;
use App\Models\Equipamento;
use App\Models\InterfaceRede;
use App\Models\Rede;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Gera a configuração do servidor DHCP (ISC dhcpd.conf ou Kea JSON) a partir das redes
 * com active_dhcp e dos equipamentos alocados nelas (IP fixo por MAC address).
 *
 * As duas são independentes: o dhcpd usa dhcp_global e dhcpd_subnet_options; o Kea usa
 * kea_global e kea_subnet_options (JSON). Os dados das redes (gateway, DNS, reservas...) valem para as duas.
 *
 * As redes são agrupadas em shared-networks pela VLAN: redes da mesma VLAN (ex.: a /30
 * pública do roteador, que é o giaddr do relay, e a rede privada dos clientes) ficam juntas.
 * Assim um MAC reservado numa VLAN não recebe IP se for ligado em outra.
 */
class DhcpConfig
{
    /** Data da última alteração em redes/equipamentos (vai no cabeçalho do dhcpd.conf) */
    public static function atualizadoEm(): string
    {
        $datas = array_filter([Rede::max('updated_at'), Equipamento::max('updated_at'), InterfaceRede::max('updated_at')]);
        return ($datas ? Carbon::parse(max($datas)) : now())->format('d/m/Y H:i:s');
    }

    /** Nome da shared-network da rede: "vlan<N>", ou "rede<id>" (sozinha) se não tiver VLAN */
    public static function sharedNetwork(Rede $rede): string
    {
        return $rede->vlan ? "vlan{$rede->vlan}" : "rede{$rede->id}";
    }

    /** shared-network → redes ativas no DHCP, agrupadas pela VLAN (ordem: VLAN, depois id) */
    private static function redesPorSharedNetwork(): array
    {
        return Rede::where('active_dhcp', true)
            ->with([
                'equipamentos' => fn ($q) => $q->ativos()->whereNotNull('ip')->orderBy('id'),
                // interfaces adicionais (ex.: Wi-Fi) só de equipamento ativo
                'interfaces' => fn ($q) => $q->whereNotNull('ip')->whereHas('equipamento', fn ($e) => $e->ativos())->orderBy('id'),
            ])
            ->orderByRaw('vlan IS NULL')->orderBy('vlan')->orderBy('id')
            ->get()
            ->groupBy(fn (Rede $rede) => self::sharedNetwork($rede))
            ->all();
    }

    public static function dhcpd(): string
    {
        $global = Config::valor('dhcp_global') ?? '';
        $dhcp = "# " . self::atualizadoEm() . "\n# build success\n\n{$global}\n\n";

        foreach (self::redesPorSharedNetwork() as $nome => $redes) {
            $dhcp .= "\nshared-network \"{$nome}\" {\n";
            $dhcp .= self::subnetsDhcpd($redes);
            $dhcp .= "}\n";
        }
        return $dhcp;
    }

    private static function subnetsDhcpd(Collection $redes): string
    {
        $dhcp = '';
        foreach ($redes as $rede) {
            $cidr = (int) $rede->cidr;
            $dhcp .= "\n  subnet {$rede->iprede} netmask " . NetworkOps::findNetmask($cidr) . " {\n"
                . "    range " . NetworkOps::findFirstIP($rede->iprede, $cidr) . ' ' . NetworkOps::findLastIP($rede->iprede, $cidr) . ";\n"
                . "    option routers {$rede->gateway};\n"
                . "    option broadcast-address " . NetworkOps::findBroadcast($rede->iprede, $cidr) . ";\n";

            foreach (['netbios' => 'netbios-name-servers', 'ntp' => 'ntp-servers', 'dns' => 'domain-name-servers'] as $campo => $opcao) {
                if (!empty($rede->$campo)) {
                    $dhcp .= "    option {$opcao} {$rede->$campo};\n";
                }
            }
            if (!empty($rede->ad_domain)) {
                $dhcp .= "    option domain-name \"{$rede->ad_domain}\";\n";
            }
            $dhcp .= "    {$rede->dhcpd_subnet_options}\n";

            foreach ($rede->equipamentos as $equipamento) {
                $dhcp .= "    host equipamento{$equipamento->id} {\n"
                    . "       hardware ethernet {$equipamento->macaddress};\n"
                    . "       fixed-address {$equipamento->ip};\n"
                    . "    }\n";
            }
            foreach ($rede->interfaces as $interface) {
                $dhcp .= "    host interface{$interface->id} {\n"
                    . "       hardware ethernet {$interface->macaddress};\n"
                    . "       fixed-address {$interface->ip};\n"
                    . "    }\n";
            }
            $dhcp .= "  }\n";
        }
        return $dhcp;
    }

    public static function kea(): array
    {
        $dhcp4 = [
            'interfaces-config' => ['interfaces' => ['*']],
            'lease-database' => ['type' => 'memfile', 'name' => '/var/lib/kea/kea-leases4.csv'],
            'control-socket' => ['socket-type' => 'unix', 'socket-name' => '/run/kea/kea4-ctrl-socket'],
            'loggers' => [[
                'name' => 'kea-dhcp4',
                'severity' => 'INFO',
                'output_options' => [['output' => '/var/log/kea/kea-dhcp4.log']],
            ]],
        ];

        foreach (self::redesPorSharedNetwork() as $nome => $redes) {
            $dhcp4['shared-networks'][] = [
                'name' => $nome,
                'subnet4' => $redes->map(fn (Rede $rede) => self::subnetKea($rede))->all(),
            ];
        }

        return ['Dhcp4' => self::mesclarKea($dhcp4, self::jsonObjeto(Config::valor('kea_global')) ?? [])];
    }

    /**
     * Subnet do Kea. Sem pools: só os equipamentos cadastrados (reservas) recebem IP,
     * como o "deny unknown-clients" do dhcpd. Pools e o resto vêm de kea_subnet_options.
     */
    private static function subnetKea(Rede $rede): array
    {
        $cidr = (int) $rede->cidr;
        $opcoes = [
            ['name' => 'routers', 'data' => $rede->gateway],
            ['name' => 'broadcast-address', 'data' => NetworkOps::findBroadcast($rede->iprede, $cidr)],
        ];
        foreach (['netbios' => 'netbios-name-servers', 'ntp' => 'ntp-servers', 'dns' => 'domain-name-servers', 'ad_domain' => 'domain-name'] as $campo => $opcao) {
            if (!empty($rede->$campo)) {
                $opcoes[] = ['name' => $opcao, 'data' => trim($rede->$campo)];
            }
        }

        $subnet = [
            // id da subnet no Kea: o IP da rede em forma numérica
            'id' => (int) sprintf('%u', ip2long($rede->iprede)),
            'subnet' => "{$rede->iprede}/{$cidr}",
            'option-data' => $opcoes,
            'reservations' => $rede->equipamentos->concat($rede->interfaces)
                ->filter(fn ($e) => $e->macaddress && $e->ip)
                ->map(fn ($e) => ['hw-address' => $e->macaddress, 'ip-address' => $e->ip])
                ->values()->all(),
        ];
        return self::mesclarKea($subnet, self::jsonObjeto($rede->kea_subnet_options) ?? []);
    }

    /**
     * Soma as opções extras (JSON) à configuração gerada: cada chave substitui a gerada,
     * exceto option-data, em que as opções são somadas (mesmo nome/código: vale a extra).
     */
    private static function mesclarKea(array $gerado, array $extra): array
    {
        foreach ($extra as $chave => $valor) {
            if ($chave === 'option-data' && is_array($valor) && isset($gerado['option-data'])) {
                $id = fn ($o) => $o['name'] ?? ('code:' . ($o['code'] ?? ''));
                $extrasIds = array_map($id, array_filter($valor, 'is_array'));
                $gerado['option-data'] = array_values(array_merge(
                    array_filter($gerado['option-data'], fn ($o) => !in_array($id($o), $extrasIds, true)),
                    $valor
                ));
            } else {
                $gerado[$chave] = $valor;
            }
        }
        return $gerado;
    }

    /** JSON de objeto ({...}) para array; null se vazio ou inválido */
    public static function jsonObjeto(?string $json): ?array
    {
        if (blank($json)) {
            return null;
        }
        $dados = json_decode($json, true);
        if (!is_array($dados)) {
            return null;
        }
        // "{}" decodifica para [] (lista vazia): ainda é um objeto
        return !array_is_list($dados) || str_starts_with(ltrim($json), '{') ? $dados : null;
    }

    /** Regra de validação: vazio ou um objeto JSON */
    public static function regraJsonObjeto(string $campo): \Closure
    {
        return function ($attribute, $value, $fail) use ($campo) {
            if (filled($value) && self::jsonObjeto($value) === null) {
                $erro = json_last_error() !== JSON_ERROR_NONE ? ' (' . json_last_error_msg() . ')' : '';
                $fail("{$campo}: precisa ser um objeto JSON, entre chaves {...}{$erro}.");
            }
        };
    }
}
