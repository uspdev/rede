<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Camada de Wi-Fi:
     *  - tipos_ap: modelos de access point com os parâmetros de rádio usados no mapa de calor
     *  - aps: access points do prédio (porta de patch panel/switch, canais, posição na planta)
     *  - plantas: escala real (metros por unidade do desenho) e ajustes do mapa de calor
     * Só cria tabelas/colunas novas; nada existente é alterado.
     */
    public function up(): void
    {
        Schema::create('tipos_ap', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('fabricante')->nullable();
            // potência máxima de transmissão (porta/cadeia + ganho de combinação), em dBm
            $table->decimal('potencia_2g', 4, 1);
            $table->decimal('potencia_5g', 4, 1);
            // ganho da antena, em dBi
            $table->decimal('ganho_2g', 4, 1);
            $table->decimal('ganho_5g', 4, 1);
            // perda atrás do AP quando montado na parede, em dB (estimativa)
            $table->decimal('atenuacao_traseira_2g', 4, 1);
            $table->decimal('atenuacao_traseira_5g', 4, 1);
            // sensibilidade de recepção (MCS0, 20 MHz), em dBm
            $table->decimal('sensibilidade_2g', 5, 1);
            $table->decimal('sensibilidade_5g', 5, 1);
            $table->text('observacao')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('aps', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('patrimonio', 30)->nullable()->unique();   // identificação/patrimônio, ex.: 008.0874793
            $table->foreignId('tipo_ap_id')->constrained('tipos_ap');
            $table->foreignId('predio_id')->constrained()->cascadeOnDelete();

            // posição na planta (em % da imagem inteira, como as outras marcações)
            $table->foreignId('planta_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('x', 8, 4)->nullable();
            $table->decimal('y', 8, 4)->nullable();
            $table->string('montagem', 10)->default('teto');      // teto | parede
            $table->unsignedSmallInteger('azimute')->default(0);   // 0-359°, para onde o AP de parede está virado (0 = topo da planta)
            $table->decimal('altura', 4, 2)->default(2.8);         // metros do piso

            $table->unsignedSmallInteger('canal_2g')->nullable();
            $table->unsignedSmallInteger('canal_5g')->nullable();
            $table->decimal('ajuste_potencia', 4, 1)->default(0);  // dB em relação à potência máxima (0, -3, -6...)

            // cabeamento
            $table->foreignId('patch_panel_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('porta_patch_panel')->nullable();
            $table->foreignId('equipamento_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('porta_switch')->nullable();

            $table->string('comentario')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['patch_panel_id', 'porta_patch_panel']);
            $table->unique(['equipamento_id', 'porta_switch']);
        });

        Schema::table('plantas', function (Blueprint $table) {
            // metros por unidade do desenho (SVG), definidos marcando dois pontos com distância conhecida
            $table->decimal('escala_m_por_unidade', 16, 8)->nullable();
            // {"x1":..,"y1":..,"x2":..,"y2":..,"metros":..} (pontos em % da imagem)
            $table->json('calibracao')->nullable();
            // ajustes do mapa de calor: atenuação por parede, sensibilidade da detecção de paredes...
            $table->json('wifi_config')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('plantas', function (Blueprint $table) {
            $table->dropColumn(['escala_m_por_unidade', 'calibracao', 'wifi_config']);
        });
        Schema::dropIfExists('aps');
        Schema::dropIfExists('tipos_ap');
    }
};
