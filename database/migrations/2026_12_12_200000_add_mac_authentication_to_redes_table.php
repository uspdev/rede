<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Expor os MAC addresses da rede na lista de MAC authentication (desligado nas redes existentes) */
    public function up(): void
    {
        Schema::table('redes', function (Blueprint $table) {
            $table->boolean('mac_authentication')->default(false)->after('active_dhcp');
        });
    }

    public function down(): void
    {
        Schema::table('redes', function (Blueprint $table) {
            $table->dropColumn('mac_authentication');
        });
    }
};
