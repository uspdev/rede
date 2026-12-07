<?php

namespace App\Support;

use App\Models\Config;
use App\Models\Equipamento;
use App\Models\Rede;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Gera a configuração do servidor DHCP (ISC dhcpd.conf ou Kea JSON) a partir das redes
 * com active_dhcp e dos equipamentos alocados nelas (IP fixo por MAC address).
 *
 * As redes são agrupadas por shared-network (Config shared_network + "default").
 */
class DhcpConfig
{
    /** Data da última alteração em redes/equipamentos (vai no cabeçalho do dhcpd.conf) */
    public static function atualizadoEm(): string
    {
        $datas = array_filter([Rede::max('updated_at'), Equipamento::max('updated_at')]);
        return ($datas ? Carbon::parse(max($datas)) : now())->format('d/m/Y H:i:s');
    }

    /** shared-network → redes ativas no DHCP, só as que têm alguma rede */
    private static function redesPorSharedNetwork(): array
    {
        // sem shared-networks extras configuradas, todas as redes ativas vão para a "default"
        $semExtras = NetworkOps::lista(Config::valor('shared_network')) === [];

        $grupos = [];
        foreach (Config::sharedNetworks() as $nome) {
            $redes = Rede::where('active_dhcp', true)
                ->when(!$semExtras, fn ($q) => $q->where(fn ($q) => $nome === 'default'
                    ? $q->where('shared_network', 'default')->orWhereNull('shared_network')->orWhere('shared_network', '')
                    : $q->where('shared_network', $nome)))
                ->with(['equipamentos' => fn ($q) => $q->ativos()->whereNotNull('ip')->orderBy('id')])
                ->orderBy('id')
                ->get();
            if ($redes->isNotEmpty()) {
                $grupos[$nome] = $redes;
            }
        }
        return $grupos;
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
            $dhcp .= "  }\n";
        }
        return $dhcp;
    }

    public static function kea(): array
    {
        $config = [
            'Dhcp4' => [
                'interfaces-config' => ['interfaces' => ['*']],
                'lease-database' => ['type' => 'memfile', 'name' => '/var/lib/kea/kea-leases4.csv'],
                'control-socket' => ['socket-type' => 'unix', 'socket-name' => '/tmp/kea4-ctrl-socket'],
                'loggers' => [[
                    'name' => 'kea-dhcp4',
                    'severity' => 'INFO',
                    'output_options' => [['output' => '/var/log/kea/kea-dhcp4.log']],
                ]],
                'option-data' => self::opcoesGlobaisKea(),
            ],
        ];

        foreach (self::redesPorSharedNetwork() as $nome => $redes) {
            $config['Dhcp4']['shared-networks'][] = [
                'name' => $nome,
                'subnet4' => $redes->map(fn (Rede $rede) => self::subnetKea($rede))->all(),
                'option-data' => [],
            ];
        }
        return $config;
    }

    private static function subnetKea(Rede $rede): array
    {
        $cidr = (int) $rede->cidr;
        $opcoes = [
            ['name' => 'routers', 'data' => $rede->gateway],
            ['name' => 'broadcast-address', 'data' => NetworkOps::findBroadcast($rede->iprede, $cidr)],
        ];
        foreach (['netbios' => 'netbios-name-servers', 'ntp' => 'ntp-servers', 'dns' => 'domain-name-servers', 'ad_domain' => 'domain-name'] as $campo => $opcao) {
            if (!empty($rede->$campo)) {
                $opcoes[] = ['name' => $opcao, 'data' => $rede->$campo];
            }
        }

        return [
            // id da subnet no Kea: o IP da rede em forma numérica
            'id' => (int) sprintf('%u', ip2long($rede->iprede)),
            'subnet' => "{$rede->iprede}/{$cidr}",
            'pools' => [['pool' => NetworkOps::findFirstIP($rede->iprede, $cidr) . ' - ' . NetworkOps::findLastIP($rede->iprede, $cidr)]],
            'option-data' => $opcoes,
            'reservations' => $rede->equipamentos
                ->filter(fn ($e) => $e->macaddress && $e->ip)
                ->map(fn ($e) => ['hw-address' => $e->macaddress, 'ip-address' => $e->ip, 'hostname' => 'equipamento' . $e->id])
                ->values()->all(),
        ];
    }

    /** As linhas "option nome valor;" do dhcp_global viram option-data do Kea */
    private static function opcoesGlobaisKea(): array
    {
        $opcoes = [];
        foreach (explode("\n", Config::valor('dhcp_global') ?? '') as $linha) {
            if (preg_match('/^\s*option\s+([a-z0-9\-]+)\s+(.+?);\s*$/i', $linha, $m)) {
                $opcoes[] = ['name' => $m[1], 'data' => trim($m[2])];
            }
        }
        return $opcoes;
    }
}
