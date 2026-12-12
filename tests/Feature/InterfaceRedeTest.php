<?php

namespace Tests\Feature;

use App\Models\Equipamento;
use App\Models\InterfaceRede;
use App\Models\Rede;
use App\Models\User;
use App\Support\DhcpConfig;
use App\Support\NetworkOps;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Interfaces de rede adicionais: o mesmo equipamento com outro MAC (ex.: Wi-Fi) em outra rede.
 * DatabaseTransactions: nada é gravado no banco local.
 */
class InterfaceRedeTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::all()->first(fn ($u) => Gate::forUser($u)->allows('admin'));
        if (!$admin) {
            $this->markTestSkipped('Precisa de um admin no banco local.');
        }
        $this->admin = $admin;
        config(['audit.console' => true]);
    }

    private function rede(string $prefixo): Rede
    {
        return Rede::create([
            'nome' => 'Rede Teste ' . uniqid(), 'iprede' => "{$prefixo}.0", 'cidr' => 29, 'gateway' => "{$prefixo}.1",
            'active_dhcp' => true,
        ]);
    }

    private function equipamento(Rede $rede, string $mac): Equipamento
    {
        $eq = new Equipamento(['macaddress' => $mac]);
        $eq->alocar($rede->id, null);
        $eq->save();
        return $eq;
    }

    public function test_computador_cabeado_com_wifi_em_outra_rede(): void
    {
        $cabeada = $this->rede('10.97.0');
        $wifi = $this->rede('10.97.1');
        $eq = $this->equipamento($cabeada, '02:97:00:00:00:01');
        $this->actingAs($this->admin);

        $this->post("/equipamentos/{$eq->id}/interfaces", ['nome' => 'Wi-Fi', 'macaddress' => '02-97-00-00-00-02', 'rede_id' => $wifi->id])
            ->assertRedirect("/equipamentos/{$eq->id}")->assertSessionHasNoErrors();
        $i = $eq->interfaces()->firstOrFail();
        $this->assertSame('02:97:00:00:00:02', $i->macaddress, 'MAC normalizado');
        $this->assertSame('10.97.1.2', $i->ip);
        $this->assertSame('10.97.0.2', $eq->fresh()->ip, 'a interface principal não muda');

        // as duas no DHCP, cada uma na sua rede
        $dhcpd = DhcpConfig::dhcpd();
        $this->assertStringContainsString("hardware ethernet 02:97:00:00:00:01;\n       fixed-address 10.97.0.2;", $dhcpd);
        $this->assertStringContainsString("host interface{$i->id} {\n       hardware ethernet 02:97:00:00:00:02;\n       fixed-address 10.97.1.2;", $dhcpd);
        $kea = collect(DhcpConfig::kea()['Dhcp4']['shared-networks'])->pluck('subnet4')->flatten(1)->keyBy('subnet');
        $this->assertContains(['hw-address' => '02:97:00:00:00:02', 'ip-address' => '10.97.1.2'], $kea['10.97.1.0/29']['reservations']);

        // a página do equipamento e a da rede mostram a interface; a busca acha pelo MAC do Wi-Fi
        $this->get("/equipamentos/{$eq->id}")->assertOk()->assertSee('02:97:00:00:00:02')->assertSee('Wi-Fi');
        $this->get("/redes/{$wifi->id}")->assertOk()->assertSee('02:97:00:00:00:02');
        $this->get('/equipamentos?search=02:97:00:00:00:02')->assertOk()->assertSee('02:97:00:00:00:01');
        $this->get("/equipamentos?rede_id={$wifi->id}")->assertOk()->assertSee('02:97:00:00:00:01');
        // a lista mostra o IP e a rede de cada interface
        $this->get('/equipamentos?search=02:97:00:00:00:02')->assertOk()
            ->assertSee('Wi-Fi: 10.97.1.2')->assertSee($wifi->nome)->assertSee($cabeada->nome);
    }

    public function test_ip_e_mac_nao_se_repetem_entre_equipamentos_e_interfaces(): void
    {
        $rede = $this->rede('10.97.2');   // 5 IPs
        $eq = $this->equipamento($rede, '02:97:00:00:01:01');   // .2
        $this->actingAs($this->admin);

        // MAC de equipamento não serve para interface, e vice-versa
        $this->post("/equipamentos/{$eq->id}/interfaces", ['macaddress' => '02:97:00:00:01:01', 'rede_id' => $rede->id])
            ->assertSessionHasErrorsIn('interface', 'macaddress');
        $this->post("/equipamentos/{$eq->id}/interfaces", ['macaddress' => '02:97:00:00:01:02', 'rede_id' => $rede->id, 'ip' => '10.97.2.2'])
            ->assertSessionHasErrorsIn('interface', 'ip');   // IP do equipamento
        $this->post("/equipamentos/{$eq->id}/interfaces", ['macaddress' => '02:97:00:00:01:02', 'rede_id' => $rede->id])
            ->assertSessionHasNoErrors();
        $i = InterfaceRede::where('macaddress', '02:97:00:00:01:02')->firstOrFail();
        $this->assertSame('10.97.2.3', $i->ip, 'pula o IP do equipamento');
        $this->post('/equipamentos', ['macaddress' => '02:97:00:00:01:02', 'rede_id' => $rede->id])->assertSessionHasErrors('macaddress');

        // equipamento novo pula o IP da interface; a contagem de livres desconta
        $outro = $this->equipamento($rede, '02:97:00:00:01:03');
        $this->assertSame('10.97.2.4', $outro->ip);
        $this->assertSame(2, NetworkOps::numberAvailableIPs($rede));
        $this->getJson("/equipamentos/verificar-ip?rede_id={$rede->id}&ip=10.97.2.3")->assertJson(['livre' => false]);
        $this->getJson("/equipamentos/proximo-ip?rede_id={$rede->id}")->assertJson(['ip' => '10.97.2.5']);
        // na edição da interface, o IP dela mesma conta como livre
        $this->getJson("/equipamentos/verificar-ip?rede_id={$rede->id}&ip=10.97.2.3&ignorar_interface={$i->id}")->assertJson(['livre' => true]);
        // a página traz os formulários com o script de MAC/IP; o de adicionar não leva o id de nenhuma interface
        $this->get("/equipamentos/{$eq->id}")->assertOk()
            ->assertSee('data-interface="' . $i->id . '"', false)
            ->assertSee('data-interface=""', false)
            ->assertSee('ignorar_interface', false);

        // editar mantendo o próprio IP; remover libera o IP
        $this->put("/interfaces/{$i->id}", ['nome' => 'Wi-Fi', 'macaddress' => '02:97:00:00:01:02', 'rede_id' => $rede->id, 'ip' => '10.97.2.3'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Wi-Fi', $i->fresh()->nome);
        $this->delete("/interfaces/{$i->id}")->assertRedirect();
        $this->assertNull(InterfaceRede::find($i->id));
        $this->assertSame(3, NetworkOps::numberAvailableIPs($rede));
    }

    public function test_desativar_equipamento_tira_as_interfaces_do_dhcp(): void
    {
        $cabeada = $this->rede('10.97.3');
        $wifi = $this->rede('10.97.4');
        $eq = $this->equipamento($cabeada, '02:97:00:00:02:01');
        $this->actingAs($this->admin);
        $this->post("/equipamentos/{$eq->id}/interfaces", ['macaddress' => '02:97:00:00:02:02', 'rede_id' => $wifi->id])->assertSessionHasNoErrors();

        $this->put("/equipamentos/{$eq->id}/desativar")->assertRedirect();
        $i = $eq->interfaces()->firstOrFail();
        $this->assertNull($i->ip);
        $this->assertNull($i->rede_id);
        $this->assertStringNotContainsString('02:97:00:00:02:02', DhcpConfig::dhcpd());
    }

    public function test_excluir_e_migrar_rede_levam_as_interfaces(): void
    {
        $cabeada = $this->rede('10.97.5');
        $wifi = $this->rede('10.97.6');
        $destino = $this->rede('10.97.7');
        $eq = $this->equipamento($cabeada, '02:97:00:00:03:01');
        $this->actingAs($this->admin);
        $this->post("/equipamentos/{$eq->id}/interfaces", ['macaddress' => '02:97:00:00:03:02', 'rede_id' => $wifi->id])->assertSessionHasNoErrors();
        $i = $eq->interfaces()->firstOrFail();

        $this->post('/redes/migrar', ['from' => $wifi->id, 'to' => $destino->id])->assertSessionHasNoErrors();
        $this->assertSame($destino->id, $i->fresh()->rede_id);
        $this->assertSame('10.97.7.2', $i->fresh()->ip);

        $this->delete("/redes/{$destino->id}")->assertRedirect();
        $this->assertNull($i->fresh()->ip);
        $this->assertNull($i->fresh()->rede_id);
        $this->assertSame('10.97.5.2', $eq->fresh()->ip, 'a interface principal continua');
    }

    public function test_administrador_de_rede_so_usa_as_redes_dele(): void
    {
        $minha = $this->rede('10.97.8');
        $outra = $this->rede('10.97.9');
        $eq = $this->equipamento($minha, '02:97:00:00:04:01');
        $user = User::forceCreate(['name' => 'Adm Rede Teste', 'email' => 'admrede' . uniqid() . '@example.com', 'codpes' => random_int(9000000, 9999999)]);
        $minha->administradores()->attach($user->id);
        $this->actingAs($user);

        $this->post("/equipamentos/{$eq->id}/interfaces", ['macaddress' => '02:97:00:00:04:02', 'rede_id' => $outra->id])
            ->assertSessionHasErrorsIn('interface', 'rede_id');
        $this->post("/equipamentos/{$eq->id}/interfaces", ['macaddress' => '02:97:00:00:04:02', 'rede_id' => $minha->id])
            ->assertSessionHasNoErrors();
        $this->assertSame('10.97.8.3', InterfaceRede::where('macaddress', '02:97:00:00:04:02')->value('ip'));

        // equipamento de outra rede: não mexe
        $alheio = $this->equipamento($outra, '02:97:00:00:04:03');
        $this->post("/equipamentos/{$alheio->id}/interfaces", ['macaddress' => '02:97:00:00:04:04', 'rede_id' => $minha->id])->assertForbidden();
    }
}
