<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tipo de equipamento ↔ tipo de porta de patch panel: ao ligar um equipamento numa porta de
 * patch panel, a porta passa a ter o tipo correspondente (ex.: Desktop → "Computador").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tipos_equipamento', function (Blueprint $table) {
            $table->foreignId('tipo_porta_id')->nullable()->after('cor')->constrained('tipo_portas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tipos_equipamento', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tipo_porta_id');
        });
    }
};
