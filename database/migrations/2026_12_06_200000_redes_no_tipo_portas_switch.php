<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Troca a VLAN avulsa do tipo de porta de switch por redes associadas:
     * no máximo uma rede untagged (tagged = false) e várias tagged por tipo.
     * A regra de "uma só untagged" é garantida na validação do formulário.
     */
    public function up(): void
    {
        Schema::create('rede_tipo_porta_switch', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipo_porta_switch_id')->constrained('tipo_portas_switch')->cascadeOnDelete();
            $table->foreignId('rede_id')->constrained('redes')->cascadeOnDelete();
            $table->boolean('tagged')->default(true);
            $table->timestamps();
            $table->unique(['tipo_porta_switch_id', 'rede_id']);
        });

        Schema::table('tipo_portas_switch', function (Blueprint $table) {
            $table->dropColumn('vlan');
        });
    }

    public function down(): void
    {
        Schema::table('tipo_portas_switch', function (Blueprint $table) {
            $table->unsignedSmallInteger('vlan')->nullable()->after('cor');
        });

        Schema::dropIfExists('rede_tipo_porta_switch');
    }
};
