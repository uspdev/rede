<?php

namespace Tests\Feature;

use App\Models\Equipamento;
use App\Models\Rede;
use App\Models\TipoEquipamento;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Tipos de equipamento e o vínculo N:N com equipamentos.
 * DatabaseTransactions: nada é gravado no banco local.
 */
class TipoEquipamentoTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $admin = User::all()->first(fn ($u) => Gate::forUser($u)->allows('admin'));
        if (!$admin) {
            $this->markTestSkipped('Nenhum usuário admin no banco local.');
        }
        return $admin;
    }

    public function test_crud_de_tipo_de_equipamento(): void
    {
        $this->actingAs($this->admin());

        $this->get('/tipos-equipamento')->assertOk()->assertSee('Tipos de Equipamento');
        $this->get('/tipos-equipamento/create')->assertOk();

        $this->post('/tipos-equipamento', ['nome' => 'Impressora Teste', 'cor' => '#112233'])
            ->assertRedirect('/tipos-equipamento');
        $tipo = TipoEquipamento::where('nome', 'Impressora Teste')->firstOrFail();

        $this->post('/tipos-equipamento', ['nome' => 'Impressora Teste'])->assertSessionHasErrors('nome');

        $this->get("/tipos-equipamento/{$tipo->id}/edit")->assertOk()->assertSee('Impressora Teste');
        $this->put("/tipos-equipamento/{$tipo->id}", ['nome' => 'Impressora Laser Teste', 'descricao' => 'x'])
            ->assertRedirect('/tipos-equipamento');
        $this->assertSame('Impressora Laser Teste', $tipo->fresh()->nome);

        $this->delete("/tipos-equipamento/{$tipo->id}")->assertRedirect('/tipos-equipamento');
        $this->assertNull($tipo->fresh());
    }

    public function test_equipamento_com_varios_tipos(): void
    {
        $this->actingAs($this->admin());
        $rede = Rede::create([
            'nome' => 'Rede Teste ' . uniqid(), 'iprede' => '10.99.0.0', 'cidr' => 29, 'gateway' => '10.99.0.1',
            'shared_network' => 'default', 'active_dhcp' => true,
        ]);
        $impressora = TipoEquipamento::create(['nome' => 'Impressora T ' . uniqid()]);
        $scanner = TipoEquipamento::create(['nome' => 'Scanner T ' . uniqid()]);

        $this->post('/equipamentos', [
            'macaddress' => '02:AA:BB:CC:DD:01', 'ativo' => 1, 'rede_id' => $rede->id,
            'tipos' => [$impressora->id, $scanner->id],
        ])->assertSessionHasNoErrors();
        $eq = Equipamento::where('macaddress', '02:AA:BB:CC:DD:01')->firstOrFail();
        $this->assertEqualsCanonicalizing([$impressora->id, $scanner->id], $eq->tipos->pluck('id')->all());

        $this->get('/equipamentos?tipo_equipamento_id=' . $scanner->id)->assertOk()->assertSee('02:AA:BB:CC:DD:01');
        $this->get("/equipamentos/{$eq->id}")->assertOk()->assertSee($scanner->nome);
        $this->get("/equipamentos/{$eq->id}/edit")->assertOk()->assertSee($impressora->nome);

        // tipo em uso não pode ser excluído
        $this->delete("/tipos-equipamento/{$scanner->id}");
        $this->assertNotNull($scanner->fresh());

        // editar sem tipos remove todos
        $this->put("/equipamentos/{$eq->id}", [
            'macaddress' => $eq->macaddress, 'ativo' => 1, 'rede_id' => $rede->id, 'ip' => $eq->ip,
        ])->assertSessionHasNoErrors();
        $this->assertCount(0, $eq->fresh()->tipos);

        $this->post('/equipamentos', [
            'macaddress' => '02:AA:BB:CC:DD:02', 'ativo' => 1, 'rede_id' => $rede->id, 'tipos' => [999999],
        ])->assertSessionHasErrors('tipos.0');
    }
}
