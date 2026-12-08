<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Equipamento de uma rede de APs (rede associada a um tipo de AP) guarda o tipo de AP.
     * O AP (prédio, planta, rádio) continua na tabela aps e fica com o mesmo tipo.
     * Os equipamentos que já são AP recebem o tipo do AP. Num banco novo não há dados.
     */
    public function up(): void
    {
        Schema::table('equipamentos', function (Blueprint $table) {
            $table->foreignId('tipo_ap_id')->nullable()->after('modelo_switch_id')->constrained('tipos_ap')->nullOnDelete();
        });

        foreach (DB::table('aps')->get(['equipamento_id', 'tipo_ap_id']) as $ap) {
            DB::table('equipamentos')->where('id', $ap->equipamento_id)->update(['tipo_ap_id' => $ap->tipo_ap_id]);
        }
    }

    public function down(): void
    {
        Schema::table('equipamentos', function (Blueprint $table) {
            $table->dropForeign(['tipo_ap_id']);
            $table->dropColumn('tipo_ap_id');
        });
    }
};
