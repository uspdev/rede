<?php

namespace Tests\Feature;

use App\Models\Config;
use App\Models\Equipamento;
use App\Models\Rede;
use App\Models\User;
use App\Support\DhcpConfig;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Geração do Kea: opções extras por subnet e globais, e a conversão do dhcp_global.
 * DatabaseTransactions: nada é gravado no banco local.
 */
class KeaConfigTest extends TestCase
{
    use DatabaseTransactions;

    private function subnet(array $kea, string $cidr): ?array
    {
        foreach ($kea['Dhcp4']['shared-networks'] ?? [] as $sn) {
            foreach ($sn['subnet4'] as $s) {
                if ($s['subnet'] === $cidr) {
                    return $s;
                }
            }
        }
        return null;
    }

    public function test_kea_sem_pool_por_padrao_e_com_opcoes_extras(): void
    {
        // o dhcp_global é só do dhcpd: não pode aparecer no Kea
        Config::definir('dhcp_global', "default-lease-time 3600;\nauthoritative;\noption domain-name \"dhcpd.usp.br\";");
        Config::definir('kea_global', json_encode([
            'valid-lifetime' => 86400,
            'authoritative' => true,
            'option-data' => [['name' => 'domain-name', 'data' => 'exemplo.usp.br']],
            'client-classes' => [['name' => 'voip', 'test' => "option[60].text == 'yealink'", 'only-if-required' => true]],
        ]));

        $fechada = Rede::create(['nome' => 'Kea Fechada ' . uniqid(), 'iprede' => '10.98.0.0', 'cidr' => 29, 'gateway' => '10.98.0.1',
            'shared_network' => 'default', 'active_dhcp' => true]);
        $aberta = Rede::create(['nome' => 'Kea Aberta ' . uniqid(), 'iprede' => '10.98.1.0', 'cidr' => 29, 'gateway' => '10.98.1.1',
            'shared_network' => 'default', 'active_dhcp' => true, 'dns' => '8.8.8.8',
            'kea_subnet_options' => '{"pools": [{"pool": "10.98.1.2 - 10.98.1.6"}], "option-data": [{"name": "domain-name-servers", "data": "1.1.1.1"}], "require-client-classes": ["voip"]}']);
        $eq = new Equipamento(['macaddress' => '02:98:00:00:00:01', 'ativo' => true]);
        $eq->alocar($fechada->id, null);
        $eq->save();

        $kea = DhcpConfig::kea();
        $d = $kea['Dhcp4'];
        $this->assertSame(86400, $d['valid-lifetime']);
        $this->assertTrue($d['authoritative']);
        $this->assertSame([['name' => 'domain-name', 'data' => 'exemplo.usp.br']], $d['option-data']);
        $this->assertSame('/var/lib/kea/kea-leases4.csv', $d['lease-database']['name'], 'base gerada continua');
        $this->assertSame('voip', $d['client-classes'][0]['name']);

        $s1 = $this->subnet($kea, '10.98.0.0/29');
        $this->assertArrayNotHasKey('pools', $s1, 'sem kea_subnet_options: só reservas');
        $this->assertSame([['hw-address' => '02:98:00:00:00:01', 'ip-address' => $eq->ip]], $s1['reservations']);

        $s2 = $this->subnet($kea, '10.98.1.0/29');
        $this->assertSame([['pool' => '10.98.1.2 - 10.98.1.6']], $s2['pools']);
        $this->assertSame(['voip'], $s2['require-client-classes']);
        $dns = array_values(array_filter($s2['option-data'], fn ($o) => $o['name'] === 'domain-name-servers'));
        $this->assertSame([['name' => 'domain-name-servers', 'data' => '1.1.1.1']], $dns, 'option-data extra substitui a de mesmo nome');
        $this->assertContains('routers', array_column($s2['option-data'], 'name'));
    }

    public function test_formularios_validam_json(): void
    {
        $admin = User::all()->first(fn ($u) => Gate::forUser($u)->allows('admin'));
        if (!$admin) {
            $this->markTestSkipped('Precisa de um admin no banco local.');
        }
        $this->actingAs($admin);

        $this->get('/config')->assertOk()->assertSee('Configuração global do Kea');
        $this->post('/config', ['kea_global' => '[1, 2]'])->assertSessionHasErrors('kea_global');
        $this->post('/config', ['kea_global' => '{"x": '])->assertSessionHasErrors('kea_global');
        $this->post('/config', ['dhcp_global' => 'authoritative;', 'kea_global' => '{}'])->assertSessionHasNoErrors();

        $rede = Rede::where('active_dhcp', true)->first() ?? $this->markTestSkipped('Sem rede no banco local.');
        $this->get("/redes/{$rede->id}/edit")->assertOk()->assertSee('Opções extras da subnet (Kea, JSON)');
        $dados = $rede->only(['nome', 'iprede', 'cidr', 'gateway', 'vlan', 'dns', 'ntp', 'netbios', 'ad_domain', 'shared_network', 'dhcpd_subnet_options', 'active_dhcp']);
        $this->put("/redes/{$rede->id}", $dados + ['kea_subnet_options' => 'pools'])->assertSessionHasErrors('kea_subnet_options');
        $this->put("/redes/{$rede->id}", $dados + ['kea_subnet_options' => '{"pools": []}'])->assertSessionHasNoErrors();
        $this->assertSame('{"pools": []}', $rede->fresh()->kea_subnet_options);
    }
}
