<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Relatórios de obra por planta (substituem a "planta pública" e a "visibilidade dos pontos"):
 * o admin escolhe a planta, as salas, os pontos e a infraestrutura (eletrocalhas, canaletas, dutos)
 * que interessam a uma reforma; enquanto o relatório estiver ativo, ele aparece na home para
 * quem for executar a obra (página e PDF, sem login).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relatorios_obra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planta_id')->constrained('plantas')->cascadeOnDelete();
            $table->string('titulo');
            $table->text('descricao')->nullable();
            $table->string('empresa')->nullable();
            $table->boolean('ativo')->default(true);
            $table->boolean('enquadrar')->default(true);
            $table->boolean('mostrar_outras_salas')->default(false);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('relatorio_obra_ponto', function (Blueprint $table) {
            $table->foreignId('relatorio_obra_id')->constrained('relatorios_obra')->cascadeOnDelete();
            $table->foreignId('patch_panel_sala_id')->constrained('patch_panel_sala')->cascadeOnDelete();
            $table->primary(['relatorio_obra_id', 'patch_panel_sala_id'], 'rop_pk');
        });

        Schema::create('relatorio_obra_sala', function (Blueprint $table) {
            $table->foreignId('relatorio_obra_id')->constrained('relatorios_obra')->cascadeOnDelete();
            $table->foreignId('sala_id')->constrained('salas')->cascadeOnDelete();
            $table->primary(['relatorio_obra_id', 'sala_id'], 'ros_pk');
        });

        Schema::create('relatorio_obra_percurso', function (Blueprint $table) {
            $table->foreignId('relatorio_obra_id')->constrained('relatorios_obra')->cascadeOnDelete();
            $table->foreignId('planta_percurso_id')->constrained('planta_percursos')->cascadeOnDelete();
            $table->primary(['relatorio_obra_id', 'planta_percurso_id'], 'ropc_pk');
        });

        // "Deixar planta pública" e "visibilidade dos pontos" deixam de existir
        if (Schema::hasColumn('plantas', 'public')) {
            Schema::table('plantas', fn (Blueprint $table) => $table->dropColumn('public'));
        }
        if (Schema::hasColumn('patch_panel_sala', 'visible')) {
            Schema::table('patch_panel_sala', fn (Blueprint $table) => $table->dropColumn('visible'));
        }
    }

    public function down(): void
    {
        Schema::table('plantas', fn (Blueprint $table) => $table->boolean('public')->default(false));
        Schema::table('patch_panel_sala', fn (Blueprint $table) => $table->boolean('visible')->nullable()->default(false));
        Schema::dropIfExists('relatorio_obra_percurso');
        Schema::dropIfExists('relatorio_obra_sala');
        Schema::dropIfExists('relatorio_obra_ponto');
        Schema::dropIfExists('relatorios_obra');
    }
};
