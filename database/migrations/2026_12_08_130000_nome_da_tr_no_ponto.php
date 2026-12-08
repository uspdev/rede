<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Se o nome da TR entra na identificação dos pontos (portas de patch panel):
     * marcado "TR1-A-2-18", desmarcado "A-2-18". Padrão: desmarcado (as TRs existentes ficam sem o nome no ponto).
     */
    public function up(): void
    {
        Schema::table('telecom_rooms', function (Blueprint $table) {
            $table->boolean('nome_no_ponto')->default(false)->after('descricao');
        });
    }

    public function down(): void
    {
        Schema::table('telecom_rooms', function (Blueprint $table) {
            $table->dropColumn('nome_no_ponto');
        });
    }
};
