<?php

namespace Tests\Feature;

use App\Models\Planta;
use App\Models\Predio;
use App\Models\Rack;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Impressões no nível do prédio (todos os racks / todas as plantas).
 * DatabaseTransactions: nada é gravado no banco local.
 */
class ImpressaoPredioTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $admin = User::all()->first(fn ($u) => Gate::forUser($u)->allows('admin'));
        if (!$admin) {
            $this->markTestSkipped('Precisa de um admin no banco local.');
        }
        return $admin;
    }

    public function test_imprime_um_rack(): void
    {
        $rack = Rack::first() ?? $this->markTestSkipped('Sem racks.');

        $this->actingAs($this->admin())->get("/racks/{$rack->id}/imprimir")
            ->assertOk()
            ->assertSee('Rack ' . $rack->nome)
            ->assertDontSee('Conferência dos racks</h1>', false);
    }

    public function test_imprime_todos_os_racks_do_predio(): void
    {
        $predio = Predio::whereHas('racks')->first() ?? $this->markTestSkipped('Sem prédio com racks.');
        $racks = Rack::where('predio_id', $predio->id)->get();

        $resp = $this->actingAs($this->admin())->get("/predios/{$predio->id}/imprimir-racks")->assertOk();
        $resp->assertSee('Conferência dos racks');
        foreach ($racks as $rack) {
            $resp->assertSee('Rack ' . $rack->nome);
        }
        // uma folha por rack + o índice
        $this->assertSame($racks->count() + 1, substr_count($resp->getContent(), 'class="folha'));
    }

    public function test_visitante_nao_imprime_racks(): void
    {
        $predio = Predio::first() ?? $this->markTestSkipped('Sem prédios.');
        $this->get("/predios/{$predio->id}/imprimir-racks")->assertForbidden();
    }

    public function test_imprime_uma_planta(): void
    {
        $planta = Planta::first() ?? $this->markTestSkipped('Sem plantas.');

        $this->actingAs($this->admin())->get("/plantas/imprimir/{$planta->id}")
            ->assertOk()
            ->assertSee('id="colunas"', false)          // divisão manual só para uma planta
            ->assertSee('class="cfg-planta"', false);
    }

    public function test_imprime_todas_as_plantas_do_predio(): void
    {
        $predio = Predio::whereHas('plantas')->first() ?? $this->markTestSkipped('Sem prédio com plantas.');
        $qtde = Planta::where('predio_id', $predio->id)->count();

        $resp = $this->actingAs($this->admin())->get("/predios/{$predio->id}/imprimir-plantas")->assertOk();
        $resp->assertSee('Divisão automática por planta')->assertDontSee('id="colunas"', false);
        $this->assertSame($qtde, substr_count($resp->getContent(), 'class="cfg-planta"'));
    }

    public function test_pagina_do_predio_tem_links_das_impressoes(): void
    {
        $predio = Predio::first() ?? $this->markTestSkipped('Sem prédios.');

        $this->actingAs($this->admin())->get("/predios/{$predio->id}")
            ->assertOk()
            ->assertSee(route('predios.imprimir-plantas', ['predio' => $predio]))
            ->assertSee(route('predios.imprimir-racks', ['predio' => $predio]));
    }
}
