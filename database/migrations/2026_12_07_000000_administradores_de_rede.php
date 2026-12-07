<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sai redes.onlyadmin; entra a lista de usuários (não admin) que administram
     * os equipamentos de uma rede: cadastrar, alterar e remover, sem ver nem mexer na rede.
     */
    public function up(): void
    {
        Schema::create('rede_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rede_id')->constrained('redes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['rede_id', 'user_id']);
        });

        Schema::table('redes', function (Blueprint $table) {
            $table->dropColumn('onlyadmin');
        });
    }

    public function down(): void
    {
        Schema::table('redes', function (Blueprint $table) {
            $table->boolean('onlyadmin')->nullable()->default(true);
        });

        Schema::dropIfExists('rede_user');
    }
};
