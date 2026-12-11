<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Prédios atendidos por uma rede: nenhum, um ou vários */
    public function up(): void
    {
        Schema::create('predio_rede', function (Blueprint $table) {
            $table->id();
            $table->foreignId('predio_id')->constrained('predios')->cascadeOnDelete();
            $table->foreignId('rede_id')->constrained('redes')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['predio_id', 'rede_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('predio_rede');
    }
};
