<?php

namespace Tests\Feature;

use App\Models\Config;
use App\Models\Equipamento;
use App\Models\File;
use App\Models\Rede;
use App\Models\User;
use App\Support\DhcpConfig;
use App\Support\NetworkOps;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Cadastro de redes e equipamentos (vindo do copaco), alocação de IP e geração do DHCP.
 * DatabaseTransactions: nada é gravado no banco local.
 */
class EquipamentoRedeTest extends TestCase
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
        config(['audit.console' => true]); // o laravel-auditing não grava em console por padrão
    }

    private function rede(array $dados = []): Rede
    {
        return Rede::create($dados + [
            'nome' => 'Rede Teste ' . uniqid(), 'iprede' => '10.99.0.0', 'cidr' => 29, 'gateway' => '10.99.0.1',
            'active_dhcp' => true,
            'dhcpd_subnet_options' => 'deny unknown-clients;',
        ]);
    }

    private function usuarioComum(): User
    {
        $user = User::all()->first(fn ($u) => Gate::forUser($u)->allows('user') && Gate::forUser($u)->denies('admin'));
        if (!$user) {
            $user = User::forceCreate(['name' => 'Usuário Teste', 'email' => 'teste' . uniqid() . '@example.com', 'codpes' => random_int(9000000, 9999999)]);
            $user->givePermissionTo(\Spatie\Permission\Models\Permission::where('name', 'user')->firstOrFail());
        }
        return $user;
    }

    public function test_calculos_de_rede(): void
    {
        $this->assertSame('255.255.255.248', NetworkOps::findNetmask(29));
        $this->assertSame('255.255.0.0', NetworkOps::findNetmask(16));
        $this->assertSame('10.99.0.7', NetworkOps::findBroadcast('10.99.0.0', 29));
        $this->assertSame('10.99.0.1', NetworkOps::findFirstIP('10.99.0.0', 29));
        $this->assertSame('10.99.0.6', NetworkOps::findLastIP('10.99.0.0', 29));
        $this->assertTrue(NetworkOps::pertenceRede('10.99.0.6', '10.99.0.0', 29));
        $this->assertFalse(NetworkOps::pertenceRede('10.99.0.7', '10.99.0.0', 29), 'broadcast não é host');
        $this->assertFalse(NetworkOps::pertenceRede('10.99.0.0', '10.99.0.0', 29), 'endereço de rede não é host');
        $this->assertSame('10.99.0.3', NetworkOps::nextIpAvailable(['10.99.0.2'], '10.99.0.0', 29, '10.99.0.1'));
        $this->assertFalse(NetworkOps::nextIpAvailable(['10.99.0.2', '10.99.0.3', '10.99.0.4', '10.99.0.5', '10.99.0.6'], '10.99.0.0', 29, '10.99.0.1'));
    }

    public function test_cadastra_equipamento_com_ip_automatico_e_esgota_a_rede(): void
    {
        $rede = $this->rede(); // /29: 6 hosts, menos o gateway = 5 IPs
        $this->actingAs($this->admin);

        $ips = [];
        foreach (range(1, 5) as $i) {
            $this->post('/equipamentos', ['macaddress' => "aa:bb:cc:00:00:0{$i}", 'rede_id' => $rede->id])->assertRedirect();
            $ips[] = Equipamento::where('macaddress', "aa:bb:cc:00:00:0{$i}")->value('ip');
        }
        $this->assertSame(['10.99.0.2', '10.99.0.3', '10.99.0.4', '10.99.0.5', '10.99.0.6'], $ips);
        $this->assertSame(0, NetworkOps::numberAvailableIPs($rede));

        // sem IP livre: cadastra, mas fica sem rede e sem IP, com aviso
        $this->post('/equipamentos', ['macaddress' => 'aa:bb:cc:00:00:09', 'rede_id' => $rede->id])
            ->assertSessionHas('alert-danger');
        $sem = Equipamento::where('macaddress', 'aa:bb:cc:00:00:09')->first();
        $this->assertNull($sem->ip);
        $this->assertNull($sem->rede_id);
        $this->assertTrue($sem->vencimento->isAfter(now()->addYears(9)), 'vencimento padrão: 10 anos');
    }

    public function test_validacoes_e_ip_manual(): void
    {
        $rede = $this->rede();
        $this->actingAs($this->admin);

        $this->post('/equipamentos', ['macaddress' => 'aa-bb-cc-00-00-01', 'rede_id' => $rede->id])->assertSessionHasErrors('macaddress');
        $this->post('/equipamentos', ['macaddress' => 'aa:bb:cc:00:00:01', 'rede_id' => $rede->id, 'ip' => '10.98.0.2'])->assertSessionHasErrors('ip');
        $this->post('/equipamentos', ['macaddress' => 'aa:bb:cc:00:00:01', 'rede_id' => $rede->id, 'patrimonio' => '123'])->assertSessionHasErrors('patrimonio');
        $this->post('/equipamentos', ['macaddress' => 'aa:bb:cc:00:00:01', 'rede_id' => $rede->id, 'vencimento' => '2000-01-01'])->assertSessionHasErrors('vencimento');

        $this->post('/equipamentos', ['macaddress' => 'aa:bb:cc:00:00:01', 'rede_id' => $rede->id, 'ip' => '10.99.0.5', 'patrimonio' => '008.048742'])
            ->assertSessionHasNoErrors();
        $eq = Equipamento::where('macaddress', 'aa:bb:cc:00:00:01')->firstOrFail();
        $this->assertSame('10.99.0.5', $eq->ip);

        // MAC repetido e IP ocupado
        $this->post('/equipamentos', ['macaddress' => 'aa:bb:cc:00:00:01', 'rede_id' => $rede->id])->assertSessionHasErrors('macaddress');
        $this->post('/equipamentos', ['macaddress' => 'aa:bb:cc:00:00:02', 'rede_id' => $rede->id, 'ip' => '10.99.0.5'])->assertSessionHas('alert-danger');
        $this->assertNull(Equipamento::where('macaddress', 'aa:bb:cc:00:00:02')->value('ip'));
        // o gateway não pode ser IP de equipamento
        $this->post('/equipamentos', ['macaddress' => 'aa:bb:cc:00:00:03', 'rede_id' => $rede->id, 'ip' => '10.99.0.1'])->assertSessionHas('alert-danger');

        // editar mantendo o próprio IP
        $this->put("/equipamentos/{$eq->id}", ['macaddress' => 'aa:bb:cc:00:00:01', 'rede_id' => $rede->id, 'ip' => '10.99.0.5', 'local' => 'Sala 2'])
            ->assertSessionMissing('alert-danger');
        $this->assertSame('10.99.0.5', $eq->fresh()->ip);
        $this->assertSame('Sala 2', $eq->fresh()->local);

        // o histórico registra a alteração
        $this->assertTrue($eq->audits()->where('event', 'updated')->exists());
        $this->get("/equipamentos/{$eq->id}")->assertOk()->assertSee('Sala 2')->assertSee('Histórico');
    }

    public function test_usuario_comum_nao_acessa_nada(): void
    {
        $user = $this->usuarioComum();
        $rede = $this->rede();
        $eq = Equipamento::create(['macaddress' => 'aa:bb:cc:00:01:01', 'vencimento' => now()->addYear(), 'user_id' => $user->id]);

        $this->actingAs($user);
        $this->get('/equipamentos')->assertForbidden();
        $this->get('/equipamentos/create')->assertForbidden();
        $this->get('/equipamentos/exportar')->assertForbidden();
        $this->post('/equipamentos', ['macaddress' => 'aa:bb:cc:00:01:02', 'rede_id' => $rede->id])->assertForbidden();
        $this->assertFalse(Equipamento::where('macaddress', 'aa:bb:cc:00:01:02')->exists());
        // nem o equipamento que leva o nome dele (dados vindos do copaco)
        $this->get("/equipamentos/{$eq->id}")->assertForbidden();
        $this->put("/equipamentos/{$eq->id}", ['macaddress' => 'aa:bb:cc:00:01:01', 'rede_id' => $rede->id])->assertForbidden();
        $this->delete("/equipamentos/{$eq->id}")->assertForbidden();
        $this->post("/equipamentos/{$eq->id}/files", [])->assertForbidden();
        $this->get('/redes')->assertForbidden();
        $this->get('/redes/migrar')->assertForbidden();
        $this->get('/config')->assertForbidden();
        $this->get('/config/dhcpd.conf')->assertForbidden();
    }

    public function test_anexos(): void
    {
        Storage::fake('local');
        $rede = $this->rede();
        $eq = Equipamento::create(['macaddress' => 'aa:bb:cc:00:02:01', 'vencimento' => now()->addYear(), 'user_id' => $this->admin->id]);
        $this->actingAs($this->admin);

        $this->post("/equipamentos/{$eq->id}/files", ['file' => UploadedFile::fake()->create("nota d'água.pdf", 10, 'application/pdf')])->assertRedirect();
        $file = $eq->files()->firstOrFail();
        Storage::disk('local')->assertExists($file->path);
        $this->get("/files/{$file->id}")->assertOk()->assertDownload();
        $this->assertStringContainsString(rawurlencode("nota d'água.pdf"), $this->get("/files/{$file->id}")->headers->get('content-disposition'));
        $this->get("/equipamentos/{$eq->id}")->assertSee("nota d'água.pdf");

        // excluir o equipamento leva os anexos junto
        $this->delete("/equipamentos/{$eq->id}")->assertRedirect('/equipamentos');
        $this->assertFalse(File::whereKey($file->id)->exists());
        Storage::disk('local')->assertMissing($file->path);
    }

    public function test_crud_e_migracao_de_redes(): void
    {
        $this->actingAs($this->admin);
        $dados = ['nome' => 'Rede Nova Teste', 'iprede' => '10.98.0.0', 'cidr' => 24, 'gateway' => '10.98.0.1', 'vlan' => 3998,
            'dns' => '8.8.8.8, 1.1.1.1', 'active_dhcp' => 1];

        $this->post('/redes', ['vlan' => ''] + $dados)->assertSessionHasErrors('vlan'); // VLAN obrigatória no DHCP

        $this->post('/redes', ['iprede' => '10.98.0.5'] + $dados)->assertSessionHasErrors('iprede'); // não é endereço de rede
        $this->post('/redes', ['gateway' => '10.97.0.1'] + $dados)->assertSessionHasErrors('gateway');
        $this->post('/redes', ['dns' => '8.8.8.8, x'] + $dados)->assertSessionHasErrors('dns');
        $this->post('/redes', $dados)->assertSessionHasNoErrors();
        $origem = Rede::where('nome', 'Rede Nova Teste')->firstOrFail();
        $this->post('/redes', ['nome' => 'Outra'] + $dados)->assertSessionHasErrors('iprede'); // mesma rede/cidr

        $this->get('/redes')->assertOk()->assertSee('Rede Nova Teste');
        $this->get("/redes/{$origem->id}")->assertOk()->assertSee('10.98.0.0/24');

        foreach ([1, 2, 3] as $i) {
            $e = new Equipamento(['macaddress' => "aa:bb:cc:00:03:0{$i}", 'vencimento' => now()->addYear(), 'user_id' => $this->admin->id]);
            $e->alocar($origem->id, null);
            $e->save();
        }

        $pequena = $this->rede(['iprede' => '10.99.2.0', 'gateway' => '10.99.2.1', 'cidr' => 30]); // 1 IP livre
        $this->post('/redes/migrar', ['from' => $origem->id, 'to' => $pequena->id])->assertSessionHas('alert-danger');
        $this->assertSame(3, $origem->equipamentos()->count());

        $destino = $this->rede();
        $this->post('/redes/migrar', ['from' => $origem->id, 'to' => $destino->id])->assertSessionHas('alert-success');
        $this->assertSame(0, $origem->equipamentos()->count());
        $this->assertSame(['10.99.0.2', '10.99.0.3', '10.99.0.4'], $destino->equipamentos()->orderBy('ip')->pluck('ip')->all());

        // excluir a rede desaloca os equipamentos
        $this->delete("/redes/{$destino->id}")->assertRedirect('/redes');
        $this->assertSame(3, Equipamento::where('macaddress', 'like', 'aa:bb:cc:00:03:%')->whereNull('rede_id')->whereNull('ip')->count());
    }

    public function test_gera_dhcpd_e_kea(): void
    {
        Config::definir('dhcp_global', "authoritative;\noption domain-name-servers 8.8.8.8;");
        $rede = $this->rede(['dns' => '1.1.1.1', 'ad_domain' => 'teste.usp.br', 'vlan' => 3999]);
        $valida = $this->rede(['iprede' => '10.99.2.0', 'gateway' => '10.99.2.1', 'vlan' => 3999]); // mesma VLAN
        $labs = $this->rede(['iprede' => '10.99.3.0', 'gateway' => '10.99.3.1', 'vlan' => 3997]);
        $semVlan = $this->rede(['iprede' => '10.99.5.0', 'gateway' => '10.99.5.1']);
        $fora = $this->rede(['iprede' => '10.99.4.0', 'gateway' => '10.99.4.1', 'active_dhcp' => false]);
        $eq = new Equipamento(['macaddress' => 'aa:bb:cc:00:04:01', 'vencimento' => now()->addYear()]);
        $eq->alocar($rede->id, null);
        $eq->save();

        $conf = DhcpConfig::dhcpd();
        $this->assertStringContainsString("authoritative;", $conf);
        $this->assertStringContainsString('shared-network "vlan3997" {', $conf);
        $this->assertStringContainsString("shared-network \"rede{$semVlan->id}\" {", $conf);
        $this->assertStringNotContainsString('shared-network "default"', $conf);
        $this->assertStringContainsString("subnet 10.99.0.0 netmask 255.255.255.248 {\n    range 10.99.0.1 10.99.0.6;", $conf);
        $this->assertStringContainsString('option domain-name "teste.usp.br";', $conf);
        $this->assertStringContainsString("host equipamento{$eq->id} {\n       hardware ethernet aa:bb:cc:00:04:01;\n       fixed-address 10.99.0.2;", $conf);
        $this->assertStringNotContainsString('10.99.4.0', $conf, 'rede fora do DHCP');

        $kea = DhcpConfig::kea();
        $this->assertArrayNotHasKey('option-data', $kea['Dhcp4'], 'o dhcp_global não vai para o Kea');
        $subnets = collect($kea['Dhcp4']['shared-networks'])->flatMap(fn ($sn) => $sn['subnet4'])->keyBy('subnet');
        $this->assertSame(['hw-address' => 'aa:bb:cc:00:04:01', 'ip-address' => '10.99.0.2'],
            $subnets['10.99.0.0/29']['reservations'][0]);
        $this->assertSame((int) sprintf('%u', ip2long('10.99.3.0')), $subnets['10.99.3.0/29']['id']);

        // shared-networks pela VLAN: mesma VLAN juntas, VLANs diferentes separadas, sem VLAN sozinha
        $porNome = collect($kea['Dhcp4']['shared-networks'])->mapWithKeys(fn ($sn) => [$sn['name'] => collect($sn['subnet4'])->pluck('subnet')->all()]);
        $this->assertSame(['10.99.0.0/29', '10.99.2.0/29'], $porNome['vlan3999']);
        $this->assertSame(['10.99.3.0/29'], $porNome['vlan3997']);
        $this->assertSame(['10.99.5.0/29'], $porNome["rede{$semVlan->id}"]);

        // telas do admin
        $this->actingAs($this->admin);
        $this->get('/config')->assertOk();
        $this->get('/config/dhcpd.conf')->assertOk()->assertSee('fixed-address 10.99.0.2;', false);
        $this->get('/config/kea.json')->assertOk()->assertJsonPath('Dhcp4.interfaces-config.interfaces.0', '*');
    }

    public function test_api_exige_chave(): void
    {
        config(['dhcp.consumer_deploy_key' => null]);
        $this->post('/api/dhcpd.conf')->assertForbidden(); // sem chave configurada, API desligada

        config(['dhcp.consumer_deploy_key' => 'segredo']);
        $this->post('/api/dhcpd.conf', ['consumer_deploy_key' => 'errada'])->assertForbidden();
        $this->post('/api/kea', ['consumer_deploy_key' => 'errada'])->assertForbidden();
        $this->post('/api/dhcpd.conf', ['consumer_deploy_key' => 'segredo'])->assertOk()->assertSee('# build success');
        $this->post('/api/kea', ['consumer_deploy_key' => 'segredo'])->assertOk()->assertJsonStructure(['Dhcp4' => ['interfaces-config', 'lease-database']]);
    }

    public function test_paginas_renderizam(): void
    {
        $rede = $this->rede();
        $this->actingAs($this->admin);
        $this->get('/equipamentos')->assertOk();
        $this->get('/equipamentos?search=x&vencidos=1&naoalocados=1&rede_id=' . $rede->id)->assertOk();
        $this->get('/equipamentos/exportar')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get('/equipamentos/create')->assertOk()->assertSee($rede->nome);
        $this->get('/redes/create')->assertOk();
        $this->get("/redes/{$rede->id}/edit")->assertOk();
        $this->get('/redes/migrar')->assertOk();
    }
}
