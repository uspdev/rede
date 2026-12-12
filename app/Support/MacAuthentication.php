<?php

namespace App\Support;

use App\Models\RadCheck;
use App\Models\Rede;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lista de MAC addresses autorizados (MAC authentication / MAB, ex.: RADIUS ou switches):
 * os equipamentos ativos e as interfaces adicionais deles, nas redes com mac_authentication.
 * Independe do DHCP: a rede não precisa estar com active_dhcp.
 */
class MacAuthentication
{
    /** @return Collection<int, array{mac: string, ip: ?string, rede: string, vlan: ?int, equipamento: int, patrimonio: ?string, interface: ?string}> */
    public static function lista(): Collection
    {
        $redes = Rede::where('mac_authentication', true)
            ->with([
                'equipamentos' => fn ($q) => $q->ativos()->orderBy('id'),
                'interfaces' => fn ($q) => $q->whereHas('equipamento', fn ($e) => $e->ativos())->with('equipamento')->orderBy('id'),
            ])
            ->orderBy('nome')->get();

        return $redes->flatMap(function (Rede $rede) {
            $linha = fn ($registro, $equipamento, $interface) => [
                'mac' => strtoupper($registro->macaddress),
                'ip' => $registro->ip,
                'rede' => $rede->nome,
                'vlan' => $rede->vlan,
                'equipamento' => $equipamento->id,
                'patrimonio' => $equipamento->patrimonio,
                'interface' => $interface ? ($interface->nome ?: 'adicional') : 'principal',
            ];
            return $rede->equipamentos->map(fn ($e) => $linha($e, $e, null))
                ->concat($rede->interfaces->map(fn ($i) => $linha($i, $i->equipamento, $i)));
        })->values();
    }

    /** MAC no formato da radcheck (o FreeRADIUS normaliza o User-Name assim): aabbccddeeff */
    public static function macRadius(string $mac): string
    {
        return strtolower(preg_replace('/[^0-9A-Fa-f]/', '', $mac));
    }

    /**
     * Deixa a radcheck igual à lista: insere os MACs novos e remove os que saíram
     * (rede desmarcada, equipamento desativado ou excluído, MAC trocado...).
     */
    public static function sincronizarRadcheck(): void
    {
        $desejados = self::lista()->pluck('mac')->map(fn ($m) => self::macRadius($m))->unique()->values();

        DB::transaction(function () use ($desejados) {
            $atuais = RadCheck::where('attribute', 'Auth-Type')->pluck('username');
            RadCheck::whereNotIn('username', $desejados)->delete();
            foreach ($desejados->diff($atuais) as $username) {
                RadCheck::create(['username' => $username, 'attribute' => 'Auth-Type', 'op' => ':=', 'value' => 'Accept']);
            }
        });
    }

    private static bool $agendada = false;

    /**
     * Chamada pelos models (equipamento, interface, rede) quando algo muda: sincroniza uma vez só,
     * depois que a transação em andamento for gravada (ou na hora, se não houver transação).
     */
    public static function agendarSincronizacao(): void
    {
        if (DB::transactionLevel() === 0) {
            self::sincronizarRadcheck();
            return;
        }
        if (self::$agendada) {
            return;
        }
        self::$agendada = true;
        DB::afterCommit(function () {
            self::$agendada = false;
            self::sincronizarRadcheck();
        });
    }

    /** Transação desfeita: o que estava agendado nela não vale mais */
    public static function cancelarAgendamento(): void
    {
        self::$agendada = false;
    }

    /** Um MAC por linha (formato "txt") */
    public static function texto(): string
    {
        return self::lista()->pluck('mac')->unique()->map(fn ($m) => $m . "\n")->implode('');
    }
}
