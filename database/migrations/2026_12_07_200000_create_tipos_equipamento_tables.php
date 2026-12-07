<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tipos de equipamento (ex.: Impressora, Câmera, Desktop) e o vínculo N:N com equipamentos.
     * Só cria tabelas novas: nenhum dado existente é alterado.
     */
    public function up(): void
    {
        Schema::create('tipos_equipamento', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->text('descricao')->nullable();
            $table->string('cor', 7)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('equipamento_tipo_equipamento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipamento_id')->constrained('equipamentos')->cascadeOnDelete();
            $table->foreignId('tipo_equipamento_id')->constrained('tipos_equipamento')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['equipamento_id', 'tipo_equipamento_id'], 'equipamento_tipo_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipamento_tipo_equipamento');
        Schema::dropIfExists('tipos_equipamento');
    }
};
