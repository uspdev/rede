<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Equipamento de uma rede de switches (rede associada a um modelo de switch) guarda o modelo.
     * Ao cadastrar o switch no rack, o modelo já vem do equipamento (e os dois ficam iguais).
     * Os equipamentos que já são switch recebem o modelo do switch. Num banco novo não há dados.
     */
    public function up(): void
    {
        Schema::table('equipamentos', function (Blueprint $table) {
            $table->foreignId('modelo_switch_id')->nullable()->after('rede_id')->constrained('modelo_switches')->nullOnDelete();
        });

        foreach (DB::table('network_switches')->whereNotNull('modelo_switch_id')->get(['equipamento_id', 'modelo_switch_id']) as $s) {
            DB::table('equipamentos')->where('id', $s->equipamento_id)->update(['modelo_switch_id' => $s->modelo_switch_id]);
        }
    }

    public function down(): void
    {
        Schema::table('equipamentos', function (Blueprint $table) {
            $table->dropForeign(['modelo_switch_id']);
            $table->dropColumn('modelo_switch_id');
        });
    }
};
