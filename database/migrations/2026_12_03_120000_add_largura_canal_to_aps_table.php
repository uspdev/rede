<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Largura do canal de cada rádio do AP, em MHz (20, 40, 80, 160). Nulo = não definida.
     * Só adiciona colunas; nada existente é alterado.
     */
    public function up(): void
    {
        Schema::table('aps', function (Blueprint $table) {
            $table->unsignedSmallInteger('largura_2g')->nullable()->after('canal_2g');
            $table->unsignedSmallInteger('largura_5g')->nullable()->after('canal_5g');
        });
    }

    public function down(): void
    {
        Schema::table('aps', function (Blueprint $table) {
            $table->dropColumn(['largura_2g', 'largura_5g']);
        });
    }
};
