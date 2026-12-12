<?php

namespace Tests\Feature;

use App\Models\Equipamento;
use App\Models\InterfaceRede;
use App\Models\Rede;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Lista de MAC authentication: só as redes marcadas, equipamentos ativos e suas interfaces adicionais.
 * DatabaseTransactions: nada é gravado no banco local.
 */
class MacAuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    private function rede(string $prefixo, bool $mac): Rede
    {
        return Rede::create([
            'nome' => 'Rede MAC ' . uniqid(), 'iprede' => "{$prefixo}.0", 'cidr' => 29, 'gateway' => "{$prefixo}.1",
            'vlan' => 300, 'active_dhcp' => false, 'mac_authentication' => $mac,
        ]);
    }

    private function equipamento(Rede $rede, string $mac): Equipamento
    {
        $eq = new Equipamento(['macaddress' => $mac]);
        $eq->alocar($rede->id, null);
        $eq->save();
        return $eq;
    }

    public function test_lista_so_redes_marcadas_e_equipamentos_ativos(): void
    {
        $marcada = $this->rede('10.96.0', true);
        $fora = $this->rede('10.96.1', false);
        $eq = $this->equipamento($marcada, '02:96:00:00:00:01');
        $this->equipamento($fora, '02:96:00:00:00:02');
        $wifi = new InterfaceRede(['nome' => 'Wi-Fi', 'macaddress' => '02:96:00:00:00:03']);
        $wifi->equipamento()->associate($this->equipamento($fora, '02:96:00:00:00:04'));
        $wifi->alocar($marcada->id, null);
        $wifi->save();
        $desativado = $this->equipamento($marcada, '02:96:00:00:00:05');
        $desativado->update(['ativo' => false]);

        config(['dhcp.consumer_deploy_key' => 'chave-teste']);
        $this->postJson('/api/mac-authentication', ['consumer_deploy_key' => 'errada'])->assertForbidden();

        $lista = collect($this->postJson('/api/mac-authentication', ['consumer_deploy_key' => 'chave-teste'])->assertOk()->json())
            ->where('rede', $marcada->nome);
        $this->assertEqualsCanonicalizing(['02:96:00:00:00:01', '02:96:00:00:00:03'], $lista->pluck('mac')->all(),
            'rede não marcada e equipamento desativado ficam fora; interface adicional entra');
        $this->assertSame(300, $lista->firstWhere('mac', '02:96:00:00:00:01')['vlan']);
        $this->assertSame('Wi-Fi', $lista->firstWhere('mac', '02:96:00:00:00:03')['interface']);

        $txt = $this->post('/api/mac-authentication', ['consumer_deploy_key' => 'chave-teste', 'formato' => 'txt'])->assertOk()->getContent();
        $this->assertStringContainsString("02:96:00:00:00:01\n", $txt);
        $this->assertStringNotContainsString('02:96:00:00:00:02', $txt);
    }

    public function test_radcheck_junta_os_macs_de_todas_as_redes_marcadas(): void
    {
        \App\Models\RadCheck::query()->delete();
        $cabeada = $this->rede('10.96.3', true);
        $wifi = $this->rede('10.96.4', true);
        $fora = $this->rede('10.96.5', false);
        $eq = $this->equipamento($cabeada, '02:96:00:00:01:01');
        $this->equipamento($wifi, '02:96:00:00:01:02');
        $naoMarcada = $this->equipamento($fora, '02:96:00:00:01:03');
        $i = new InterfaceRede(['nome' => 'Wi-Fi', 'macaddress' => '02:96:00:00:01:04']);
        $i->equipamento()->associate($eq);
        $i->alocar($wifi->id, null);
        $i->save();

        $usernames = fn () => \App\Models\RadCheck::orderBy('username')->pluck('username')->all();
        $this->assertSame(['029600000101', '029600000102', '029600000104'], $usernames(), 'duas redes marcadas, uma tabela');
        $this->assertSame(['Auth-Type', ':=', 'Accept'], array_values(\App\Models\RadCheck::first()->only('attribute', 'op', 'value')));

        // marcar a terceira rede entra; desativar o equipamento tira ele e a interface dele
        $fora->update(['mac_authentication' => true]);
        $this->assertContains('029600000103', $usernames());
        $eq->update(['ativo' => false]);
        $this->assertSame(['029600000102', '029600000103'], $usernames());
        // desmarcar a rede tira os MACs dela; excluir o equipamento também
        $wifi->update(['mac_authentication' => false]);
        $naoMarcada->delete();
        $this->assertSame([], $usernames());

        // o comando refaz a tabela
        $this->equipamento($cabeada, '02:96:00:00:01:05');
        \App\Models\RadCheck::query()->delete();
        $this->artisan('rede:sincroniza-radius')->assertSuccessful();
        $this->assertSame(['029600000105'], $usernames());
    }

    public function test_formulario_da_rede_liga_a_opcao(): void
    {
        $admin = User::all()->first(fn ($u) => Gate::forUser($u)->allows('admin')) ?? $this->markTestSkipped('Precisa de um admin no banco local.');
        $rede = $this->rede('10.96.2', false);
        $this->actingAs($admin);
        $dados = $rede->only(['nome', 'iprede', 'cidr', 'gateway', 'vlan']);

        $this->put("/redes/{$rede->id}", $dados + ['mac_authentication' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($rede->fresh()->mac_authentication);
        $this->get("/redes/{$rede->id}")->assertOk()->assertSee('MACs expostos');
        $this->get('/config/mac-authentication')->assertOk();
        // equipamento cadastrado pela tela (dentro de transação) entra na radcheck
        $this->post('/equipamentos', ['macaddress' => '02-96-00-00-02-01', 'rede_id' => $rede->id, 'ativo' => 1])->assertSessionHasNoErrors();
        $this->assertTrue(\App\Models\RadCheck::where('username', '029600000201')->exists());

        $this->put("/redes/{$rede->id}", $dados)->assertSessionHasNoErrors();   // checkbox desmarcado
        $this->assertFalse($rede->fresh()->mac_authentication);
    }
}
