<?php

namespace Tests\Feature;

use App\Models\Conexao;
use App\Models\NetworkSwitch;
use App\Models\PatchPanel;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * DatabaseTransactions: tudo é desfeito ao final, o banco local não é alterado.
 */
class ExcluirSwitchTest extends TestCase
{
    use DatabaseTransactions;

    private function cenario(): array
    {
        $admin = User::all()->first(fn ($u) => Gate::forUser($u)->allows('admin'));
        $base = NetworkSwitch::first();
        $pp = PatchPanel::first();
        if (!$admin || !$base || !$pp) {
            $this->markTestSkipped('Precisa de admin, switch e patch panel no banco local.');
        }

        $sw = NetworkSwitch::create([
            'hostname' => 'SW-TESTE-EXCLUSAO',
            'ip' => '10.255.255.254',
            'rack_id' => $base->rack_id,
            'modelo_switch_id' => $base->modelo_switch_id,
            'user_id' => $admin->id,
        ]);
        Conexao::where('patch_panel_id', $pp->id)->where('porta_patch_panel', 11)->delete();
        Conexao::create([
            'network_switch_id' => $sw->id, 'porta_switch' => 5,
            'patch_panel_id' => $pp->id, 'porta_patch_panel' => 11,
        ]);

        return [$admin, $sw, $pp];
    }

    public function test_tela_de_conferencia_lista_conexoes(): void
    {
        [$admin, $sw, $pp] = $this->cenario();

        $this->actingAs($admin)
            ->get("/switches/{$sw->id}/excluir")
            ->assertOk()
            ->assertSee('SW-TESTE-EXCLUSAO')
            ->assertSee($pp->nome)
            ->assertSee('1</strong> conexão(ões) com patch panels', false);
    }

    public function test_exige_confirmacao(): void
    {
        [$admin, $sw] = $this->cenario();

        $this->actingAs($admin)
            ->delete("/switches/{$sw->id}")
            ->assertSessionHasErrors('confirmo');

        $this->assertDatabaseHas('network_switches', ['id' => $sw->id]);
    }

    public function test_exclui_switch_e_conexoes(): void
    {
        [$admin, $sw, $pp] = $this->cenario();

        $this->actingAs($admin)
            ->delete("/switches/{$sw->id}", ['confirmo' => '1'])
            ->assertRedirect(route('racks.show', ['rack' => $sw->rack_id]));

        $this->assertDatabaseMissing('network_switches', ['id' => $sw->id]);
        $this->assertDatabaseMissing('conexoes', ['network_switch_id' => $sw->id]);
        $this->assertDatabaseHas('patch_panels', ['id' => $pp->id]);
    }

    public function test_visitante_nao_exclui(): void
    {
        [, $sw] = $this->cenario();

        $this->delete("/switches/{$sw->id}", ['confirmo' => '1'])->assertForbidden();
        $this->assertDatabaseHas('network_switches', ['id' => $sw->id]);
    }
}
