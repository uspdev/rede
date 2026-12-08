<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rack onde o equipamento fica (opcional: pode ainda não ter rack destinado).
     * Para switch é o mesmo rack do switch (os dois ficam iguais). Num banco novo não há dados.
     */
    public function up(): void
    {
        Schema::table('equipamentos', function (Blueprint $table) {
            $table->foreignId('rack_id')->nullable()->after('modelo_switch_id')->constrained('racks')->nullOnDelete();
        });

        foreach (DB::table('network_switches')->whereNotNull('rack_id')->get(['equipamento_id', 'rack_id']) as $s) {
            DB::table('equipamentos')->where('id', $s->equipamento_id)->update(['rack_id' => $s->rack_id]);
        }
    }

    public function down(): void
    {
        Schema::table('equipamentos', function (Blueprint $table) {
            $table->dropForeign(['rack_id']);
            $table->dropColumn('rack_id');
        });
    }
};
