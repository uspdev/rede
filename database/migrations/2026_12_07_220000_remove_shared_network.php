<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * As shared-networks do DHCP passam a ser definidas pela VLAN da rede
     * (redes da mesma VLAN juntas): sai a coluna redes.shared_network e a
     * configuração shared_network (lista de shared-networks).
     */
    public function up(): void
    {
        Schema::table('redes', function (Blueprint $table) {
            $table->dropColumn('shared_network');
        });
        DB::table('configs')->where('key', 'shared_network')->delete();
    }

    public function down(): void
    {
        Schema::table('redes', function (Blueprint $table) {
            $table->string('shared_network')->nullable();
        });
    }
};
