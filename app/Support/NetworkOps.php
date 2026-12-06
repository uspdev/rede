<?php

namespace App\Support;

use App\Models\Rede;

/**
 * Cálculos de IPv4 e alocação de IPs dos equipamentos nas redes (vindo do copaco).
 */
class NetworkOps
{
    /** IP está estritamente entre o endereço de rede e o broadcast? */
    public static function pertenceRede(?string $ip, ?string $iprede, $cidr): bool
    {
        $n = ip2long((string) $ip);
        $rede = ip2long((string) $iprede);
        if ($n === false || $rede === false || !is_numeric($cidr)) {
            return false;
        }
        $broadcast = ip2long(self::findBroadcast($iprede, (int) $cidr));
        return $rede < $n && $n < $broadcast;
    }

    public static function findNetmask(int $cidr): string
    {
        return long2ip((0xFFFFFFFF << (32 - $cidr)) & 0xFFFFFFFF);
    }

    public static function findBroadcast(string $iprede, int $cidr): string
    {
        $netmask = ip2long(self::findNetmask($cidr));
        return long2ip((ip2long($iprede) | (~$netmask & 0xFFFFFFFF)) & 0xFFFFFFFF);
    }

    public static function findFirstIP(string $iprede, int $cidr): string|false
    {
        return $cidr > 30 ? false : long2ip(ip2long($iprede) + 1);
    }

    public static function findLastIP(string $iprede, int $cidr): string|false
    {
        return $cidr > 30 ? false : long2ip(ip2long(self::findBroadcast($iprede, $cidr)) - 1);
    }

    /**
     * Primeiro IP livre da rede, pulando o gateway e os já alocados.
     */
    public static function nextIpAvailable(array $ipsAlocados, string $iprede, int $cidr, string $gateway): string|false
    {
        $ocupados = array_flip(array_filter(array_map('ip2long', array_merge([$gateway], array_filter($ipsAlocados)))));
        $min = ip2long($iprede);
        $max = ip2long(self::findBroadcast($iprede, $cidr));

        for ($ip = $min + 1; $ip < $max; $ip++) {
            if (!isset($ocupados[$ip])) {
                return long2ip($ip);
            }
        }
        return false;
    }

    public static function isIpAvailable(Rede $rede, string $ip, ?string $ipIgnorado = null): bool
    {
        if ($ip === $ipIgnorado) {
            return true;
        }
        return !$rede->equipamentos()->where('ip', $ip)->exists();
    }

    /**
     * Decide rede e IP de um equipamento.
     *
     * - rede sem IP: pega o próximo IP livre;
     * - IP sem rede: não aloca;
     * - rede e IP: confere se o IP é da rede e está livre ($ipIgnorado é o IP atual do próprio equipamento).
     *
     * Se não der para alocar, devolve rede e IP nulos e o motivo em 'danger'.
     *
     * @return array{rede: ?int, ip: ?string, danger: string}
     */
    public static function aloca($redeId, $ip, ?string $ipIgnorado = null): array
    {
        $ip = $ip ?: null;
        $rede = $redeId ? Rede::find($redeId) : null;
        $redeId = $rede?->id;

        if (!$rede) {
            return ['rede' => null, 'ip' => null, 'danger' => $ip ? 'Rede não especificada, equipamento não alocado.' : ''];
        }

        if (is_null($ip)) {
            $ip = self::nextIpAvailable(
                $rede->equipamentos()->whereNotNull('ip')->pluck('ip')->all(),
                $rede->iprede, (int) $rede->cidr, $rede->gateway
            );
            return $ip === false
                ? ['rede' => null, 'ip' => null, 'danger' => 'Acabaram os IPs dessa rede, equipamento não alocado!']
                : ['rede' => $redeId, 'ip' => $ip, 'danger' => ''];
        }

        if (!self::pertenceRede($ip, $rede->iprede, $rede->cidr)) {
            return ['rede' => null, 'ip' => null, 'danger' => 'O IP não pertence à rede selecionada. Equipamento não alocado.'];
        }

        if ($ip === $rede->gateway || !self::isIpAvailable($rede, $ip, $ipIgnorado)) {
            return ['rede' => null, 'ip' => null, 'danger' => 'IP não disponível na rede selecionada. Equipamento não alocado.'];
        }

        return ['rede' => $redeId, 'ip' => $ip, 'danger' => ''];
    }

    /** IPs ainda livres na rede (hosts - equipamentos - gateway). */
    public static function numberAvailableIPs(Rede $rede): int
    {
        $hosts = max(0, 2 ** (32 - (int) $rede->cidr) - 2);
        return $hosts - $rede->equipamentos()->count() - 1;
    }

    /** Lista "a, b, c" separada por vírgula, sem espaços extras e sem itens vazios. */
    public static function lista(?string $valor): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $valor)), 'strlen'));
    }
}
