<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Onde o equipamento está ligado: numa porta de patch panel (a tomada da sala) ou direto
     * numa porta de switch. Ligado no patch panel, a porta do switch não é guardada aqui:
     * ela é a do patch cord daquela porta (tabela conexoes).
     * Cada porta recebe no máximo um equipamento. Só acrescenta colunas: não mexe nos dados.
     */
    public function up(): void
    {
        Schema::table('equipamentos', function (Blueprint $table) {
            $table->foreignId('patch_panel_id')->nullable()->after('rede_id')->constrained('patch_panels')->nullOnDelete();
            $table->unsignedInteger('porta_patch_panel')->nullable()->after('patch_panel_id');
            $table->foreignId('network_switch_id')->nullable()->after('porta_patch_panel')->constrained('network_switches')->nullOnDelete();
            $table->unsignedInteger('porta_switch')->nullable()->after('network_switch_id');
            $table->unique(['patch_panel_id', 'porta_patch_panel']);
            $table->unique(['network_switch_id', 'porta_switch']);
        });
    }

    public function down(): void
    {
        Schema::table('equipamentos', function (Blueprint $table) {
            $table->dropForeign(['patch_panel_id']);
            $table->dropForeign(['network_switch_id']);
            $table->dropUnique(['patch_panel_id', 'porta_patch_panel']);
            $table->dropUnique(['network_switch_id', 'porta_switch']);
            $table->dropColumn(['patch_panel_id', 'porta_patch_panel', 'network_switch_id', 'porta_switch']);
        });
    }
};
