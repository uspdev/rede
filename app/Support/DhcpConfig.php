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
        $global = Config::valor('dhcp_global') ?? '';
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
        $dhcp4 += self::parametrosGlobaisKea($global);
        $dhcp4['option-data'] = self::opcoesGlobaisKea($global);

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
                $opcoes[] = ['name' => $opcao, 'data' => self::valorOpcaoKea($rede->$campo)];
            }
        }

        $subnet = [
            // id da subnet no Kea: o IP da rede em forma numérica
            'id' => (int) sprintf('%u', ip2long($rede->iprede)),
            'subnet' => "{$rede->iprede}/{$cidr}",
            'option-data' => $opcoes,
            'reservations' => $rede->equipamentos
                ->filter(fn ($e) => $e->macaddress && $e->ip)
                ->map(fn ($e) => ['hw-address' => $e->macaddress, 'ip-address' => $e->ip])
                ->values()->all(),
        ];
        return self::mesclarKea($subnet, self::jsonObjeto($rede->kea_subnet_options) ?? []);
    }

    /** As linhas "option nome valor;" do dhcp_global viram option-data do Kea */
    private static function opcoesGlobaisKea(string $global): array
    {
        $opcoes = [];
        foreach (explode("\n", $global) as $linha) {
            // "option x code N = tipo;" é definição de opção (no Kea vai em option-def), não valor
            if (preg_match('/^\s*option\s+([a-z0-9\-]+)\s+(.+?);\s*$/i', $linha, $m) && !preg_match('/^code\s+\d+\s*=/i', $m[2])) {
                $opcoes[] = ['name' => $m[1], 'data' => self::valorOpcaoKea($m[2])];
            }
        }
        return $opcoes;
    }

    /** default-lease-time, max-lease-time e authoritative do dhcp_global, no formato do Kea */
    private static function parametrosGlobaisKea(string $global): array
    {
        $parametros = [];
        $mapa = ['default-lease-time' => 'valid-lifetime', 'max-lease-time' => 'max-valid-lifetime', 'min-lease-time' => 'min-valid-lifetime'];
        foreach (explode("\n", $global) as $linha) {
            if (preg_match('/^\s*(default|max|min)-lease-time\s+(\d+)\s*;/i', $linha, $m)) {
                $parametros[$mapa[strtolower($m[1]) . '-lease-time']] = (int) $m[2];
            } elseif (preg_match('/^\s*(not\s+)?authoritative\s*;/i', $linha, $m)) {
                $parametros['authoritative'] = empty($m[1]);
            }
        }
        return $parametros;
    }

    /** Valor de opção no Kea: sem as aspas do dhcpd e sem espaços sobrando */
    private static function valorOpcaoKea(string $valor): string
    {
        $valor = trim($valor);
        if (strlen($valor) >= 2 && $valor[0] === '"' && str_ends_with($valor, '"')) {
            $valor = substr($valor, 1, -1);
        }
        return $valor;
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
