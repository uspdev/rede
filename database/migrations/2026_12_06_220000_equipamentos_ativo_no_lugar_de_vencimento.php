<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Troca o vencimento dos equipamentos por ativo/desativado.
     * Equipamento desativado não tem IP nem rede (e não vai para o DHCP);
     * os que hoje estão sem IP já começam desativados.
     */
    public function up(): void
    {
        Schema::table('equipamentos', function (Blueprint $table) {
            $table->boolean('ativo')->default(true)->after('ip');
        });

        DB::table('equipamentos')->whereNull('ip')->update(['ativo' => false, 'rede_id' => null]);

        Schema::table('equipamentos', function (Blueprint $table) {
            $table->dropColumn('vencimento');
        });
    }

    public function down(): void
    {
        Schema::table('equipamentos', function (Blueprint $table) {
            $table->date('vencimento')->nullable()->after('local');
        });

        DB::table('equipamentos')->update(['vencimento' => now()->addYears(10)->toDateString()]);

        Schema::table('equipamentos', function (Blueprint $table) {
            $table->dropColumn('ativo');
        });
    }
};
