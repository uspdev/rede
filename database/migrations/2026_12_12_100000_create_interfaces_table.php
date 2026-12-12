<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Interfaces de rede adicionais de um equipamento (ex.: o Wi-Fi de um computador que também
     * tem cabo). A interface principal continua nos campos macaddress/ip/rede_id de equipamentos:
     * nada do que já está cadastrado muda.
     */
    public function up(): void
    {
        Schema::create('interfaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipamento_id')->constrained('equipamentos')->cascadeOnDelete();
            $table->string('nome')->nullable();          // ex.: Wi-Fi, Cabeada 2
            $table->string('macaddress')->unique();
            $table->foreignId('rede_id')->nullable()->constrained('redes')->nullOnDelete();
            $table->string('ip')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interfaces');
    }
};
