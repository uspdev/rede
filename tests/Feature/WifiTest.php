<?php

namespace Tests\Feature;

use App\Models\Ap;
use App\Models\Conexao;
use App\Models\NetworkSwitch;
use App\Models\ModeloSwitch;
use App\Models\PatchPanel;
use App\Models\Planta;
use App\Models\Predio;
use App\Models\Rack;
use App\Models\TipoAp;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Camada de Wi-Fi: tipos de AP, APs (cabeamento), escala da planta e mapa de cobertura.
 * DatabaseTransactions: nada é gravado no banco local.
 */
class WifiTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Rack $rack;
    private Predio $predio;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::all()->first(fn ($u) => Gate::forUser($u)->allows('admin'));
        $rack = Rack::whereNotNull('predio_id')->first();
        if (!$admin || !$rack) {
            $this->markTestSkipped('Precisa de admin e rack no banco local.');
        }
        $this->admin = $admin;
        $this->rack = $rack;
        $this->predio = Predio::find($rack->predio_id);
    }

    private function tipo(): TipoAp
    {
        return TipoAp::create(TipoAp::PADRAO_R650 + ['user_id' => $this->admin->id]);
    }

    private function patchPanel(): PatchPanel
    {
        return PatchPanel::create(['nome' => 'PP-WIFI', 'rack_id' => $this->rack->id, 'qtde_portas' => 24, 'user_id' => $this->admin->id]);
    }

    private function switch(): NetworkSwitch
    {
        $modelo = ModeloSwitch::create(['nome' => 'SW 24', 'fabricante' => 'Teste', 'qtde_portas' => 24,
            'numeracao_portas' => 'horizontal', 'poe' => true, 'user_id' => $this->admin->id]);
        return NetworkSwitch::create(['hostname' => 'SW-WIFI', 'ip' => '10.255.255.250', 'rack_id' => $this->rack->id,
            'modelo_switch_id' => $modelo->id, 'user_id' => $this->admin->id]);
    }

    private function dadosAp(array $extra = []): array
    {
        return array_merge(['nome' => 'AP-T', 'tipo_ap_id' => $this->tipo()->id, 'montagem' => 'teto', 'azimute' => 0,
            'altura' => 2.8, 'ajuste_potencia' => 0, 'canal_5g' => 36, 'canal_2g' => 1], $extra);
    }

    public function test_novo_tipo_vem_com_valores_do_r650(): void
    {
        $this->actingAs($this->admin)->get('/tipos-ap/create')
            ->assertOk()
            ->assertSee('value="R650"', false)
            ->assertSee('name="potencia_5g" value="28"', false)
            ->assertSee('name="sensibilidade_2g" value="-93"', false);
    }

    public function test_cadastra_ap_e_preenche_switch_pelo_patch_cord(): void
    {
        $pp = $this->patchPanel();
        $sw = $this->switch();
        Conexao::create(['network_switch_id' => $sw->id, 'porta_switch' => 7, 'patch_panel_id' => $pp->id, 'porta_patch_panel' => 3]);

        $this->actingAs($this->admin)
            ->post("/predios/{$this->predio->id}/aps", $this->dadosAp(['patch_panel_id' => $pp->id, 'porta_patch_panel' => 3, 'network_switch_id' => '', 'porta_switch' => '']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('predios.wifi', ['predio' => $this->predio]));

        $this->assertDatabaseHas('aps', ['nome' => 'AP-T', 'predio_id' => $this->predio->id, 'patch_panel_id' => $pp->id,
            'porta_patch_panel' => 3, 'network_switch_id' => $sw->id, 'porta_switch' => 7]);
    }

    public function test_valida_cabeamento_do_ap(): void
    {
        $pp = $this->patchPanel();
        $sw = $this->switch();
        Conexao::create(['network_switch_id' => $sw->id, 'porta_switch' => 7, 'patch_panel_id' => $pp->id, 'porta_patch_panel' => 3]);
        $url = "/predios/{$this->predio->id}/aps";

        // porta além do total do switch
        $this->actingAs($this->admin)->post($url, $this->dadosAp(['network_switch_id' => $sw->id, 'porta_switch' => 25]))
            ->assertSessionHasErrors('porta_switch');
        // switch diferente do patch cord da porta
        $this->actingAs($this->admin)->post($url, $this->dadosAp(['patch_panel_id' => $pp->id, 'porta_patch_panel' => 3, 'network_switch_id' => $sw->id, 'porta_switch' => 8]))
            ->assertSessionHasErrors('porta_switch');
        // porta já usada por outro AP
        Ap::create($this->dadosAp(['nome' => 'AP-1', 'predio_id' => $this->predio->id, 'patch_panel_id' => $pp->id, 'porta_patch_panel' => 5]));
        $this->actingAs($this->admin)->post($url, $this->dadosAp(['nome' => 'AP-2', 'patch_panel_id' => $pp->id, 'porta_patch_panel' => 5]))
            ->assertSessionHasErrors('porta_patch_panel');
        // canal inexistente
        $this->actingAs($this->admin)->post($url, $this->dadosAp(['canal_5g' => 37]))->assertSessionHasErrors('canal_5g');
        // canal automático (0) é aceito e diferente de "sem canal" (null)
        $this->actingAs($this->admin)->post($url, $this->dadosAp(['nome' => 'AP-AUTO', 'canal_5g' => 0, 'canal_2g' => '']))->assertSessionHasNoErrors();
        $auto = Ap::where('nome', 'AP-AUTO')->firstOrFail();
        $this->assertSame(0, $auto->canal_5g);
        $this->assertNull($auto->canal_2g);
        $this->actingAs($this->admin)->putJson("/aps/{$auto->id}/posicao", ['canal_2g' => 0])->assertOk();
        $this->assertSame(0, $auto->fresh()->canal_2g);
        // largura do canal
        $this->actingAs($this->admin)->putJson("/aps/{$auto->id}/posicao", ['largura_5g' => 80, 'largura_2g' => 20])->assertOk();
        $this->assertDatabaseHas('aps', ['id' => $auto->id, 'largura_5g' => 80, 'largura_2g' => 20]);
        $this->actingAs($this->admin)->putJson("/aps/{$auto->id}/posicao", ['largura_2g' => 80])->assertStatus(422);
        $this->actingAs($this->admin)->post($url, $this->dadosAp(['nome' => 'AP-L', 'largura_5g' => 30]))->assertSessionHasErrors('largura_5g');
    }

    public function test_escala_da_planta(): void
    {
        $planta = Planta::where('predio_id', $this->predio->id)->first() ?? Planta::first();
        if (!$planta) {
            $this->markTestSkipped('Sem plantas.');
        }
        [, , $w, $h] = $planta->viewBox();

        // 10 m entre dois pontos na horizontal que cobrem 20% da largura
        $this->actingAs($this->admin)->putJson("/plantas/{$planta->id}/escala", ['x1' => 10, 'y1' => 50, 'x2' => 30, 'y2' => 50, 'metros' => 10])
            ->assertOk();

        $planta->refresh();
        $this->assertEqualsWithDelta(10 / (0.2 * $w), $planta->escala_m_por_unidade, 1e-6 * (10 / (0.2 * $w)) + 1e-8);
        $this->assertEqualsWithDelta(10, $planta->metrosEntre(10, 50, 30, 50), 1e-3);
        $this->assertEqualsWithDelta(50, $planta->dimensoesMetros()[0], 1e-2);

        $this->actingAs($this->admin)->putJson("/plantas/{$planta->id}/escala", ['x1' => 10, 'y1' => 10, 'x2' => 10, 'y2' => 10, 'metros' => 5])
            ->assertStatus(422);
    }

    public function test_posiciona_ap_e_paginas_renderizam(): void
    {
        $planta = Planta::where('predio_id', $this->predio->id)->first();
        if (!$planta) {
            $this->markTestSkipped('O prédio do rack não tem planta.');
        }
        $ap = Ap::create($this->dadosAp(['predio_id' => $this->predio->id]));

        $this->actingAs($this->admin)->putJson("/aps/{$ap->id}/posicao", [
            'planta_id' => $planta->id, 'x' => 40.5, 'y' => 60.25, 'montagem' => 'parede', 'azimute' => 90, 'canal_5g' => 149,
        ])->assertOk()->assertJsonPath('ap.azimute', 90);
        $this->assertDatabaseHas('aps', ['id' => $ap->id, 'planta_id' => $planta->id, 'montagem' => 'parede', 'canal_5g' => 149]);

        // tirar da planta limpa a posição
        $this->actingAs($this->admin)->putJson("/aps/{$ap->id}/posicao", ['planta_id' => null])->assertOk();
        $this->assertDatabaseHas('aps', ['id' => $ap->id, 'planta_id' => null, 'x' => null]);

        $this->actingAs($this->admin)->get("/predios/{$this->predio->id}/wifi")->assertOk()->assertSee('AP-T');
        $this->actingAs($this->admin)->get("/plantas/{$planta->id}/wifi")->assertOk()->assertSee('Cobertura Wi-Fi');
        $this->actingAs($this->admin)->get("/plantas/{$planta->id}/escala")->assertOk()->assertSee('Definir escala');
        $this->actingAs($this->admin)->get("/predios/{$this->predio->id}")->assertOk()->assertSee('Wi-Fi (access points)');
        $this->actingAs($this->admin)->get('/predios')->assertOk()->assertSee('Wi-Fi (APs)');
    }

    public function test_visitante_nao_acessa(): void
    {
        $ap = Ap::create($this->dadosAp(['predio_id' => $this->predio->id]));
        $this->get("/predios/{$this->predio->id}/wifi")->assertForbidden();
        $this->putJson("/aps/{$ap->id}/posicao", ['azimute' => 10])->assertForbidden();
    }

    public function test_visualizacao_publica_sem_login(): void
    {
        $planta = Planta::where('predio_id', $this->predio->id)->orderBy('name')->first();
        if (!$planta) {
            $this->markTestSkipped('O prédio do rack não tem planta.');
        }
        Ap::create($this->dadosAp(['nome' => 'AP-PUB', 'predio_id' => $this->predio->id, 'planta_id' => $planta->id, 'x' => 30, 'y' => 40]));

        // sem login: home, prédio, planta e imagem (inclusive planta não marcada como pública)
        $this->get('/')->assertOk()->assertSee('Wi-Fi: cobertura por prédio')->assertSee(route('wifi.publico', ['predio' => $this->predio]));
        $this->get("/wifi/{$this->predio->id}")->assertOk()->assertSee('AP-PUB')->assertSee('const PUBLICO = true', false)
            ->assertDontSee('Cadastrar AP');
        $this->get("/wifi/{$this->predio->id}/{$planta->id}")->assertOk();
        $this->get("/wifi/plantas/{$planta->id}/imagem")->assertOk()->assertHeader('Content-Type', 'image/svg+xml');

        // planta de outro prédio: 404; editar continua exigindo login
        $outra = Planta::where('predio_id', '!=', $this->predio->id)->first();
        if ($outra) {
            $this->get("/wifi/{$this->predio->id}/{$outra->id}")->assertNotFound();
        }
        $this->get("/plantas/{$planta->id}/wifi")->assertForbidden();
    }
}
