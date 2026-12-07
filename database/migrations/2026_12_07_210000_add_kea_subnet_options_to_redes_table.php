<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Opções extras da subnet no Kea (JSON), o equivalente de dhcpd_subnet_options.
     * Só adiciona a coluna (vazia): nada existente muda.
     */
    public function up(): void
    {
        Schema::table('redes', function (Blueprint $table) {
            $table->text('kea_subnet_options')->nullable()->after('dhcpd_subnet_options');
        });
    }

    public function down(): void
    {
        Schema::table('redes', function (Blueprint $table) {
            $table->dropColumn('kea_subnet_options');
        });
    }
};
