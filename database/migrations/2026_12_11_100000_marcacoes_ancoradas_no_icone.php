<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marcações (pontos e salas) presas pelo ÍCONE.
     *  - ancora_icone: o x/y é o centro do ícone. Antes era o centro do conjunto "ícone + nome", que
     *    muda com a fonte, o tamanho da tela e o zoom do navegador (a marcação "andava").
     *    Os registros antigos ficam com false e são convertidos na tela de edição da planta,
     *    medindo onde o ícone aparece (a conversão não muda nada do que se vê).
     *  - salas ganham a posição da legenda (direita, esquerda, acima, abaixo, livre), como os pontos.
     *  - o "tamanho geral" da planta (multiplicador) vira a fonte de cada marcação, para o tamanho
     *    da fonte ser um só (e poder ser definido para todas de uma vez).
     */
    public function up(): void
    {
        Schema::table('patch_panel_sala', function (Blueprint $table) {
            $table->boolean('ancora_icone')->default(false)->after('label_dy');
        });
        Schema::table('salas', function (Blueprint $table) {
            $table->string('label_position', 10)->nullable()->after('fontsize');
            $table->decimal('label_dx', 6, 2)->nullable()->after('label_position');
            $table->decimal('label_dy', 6, 2)->nullable()->after('label_dx');
            $table->boolean('ancora_icone')->default(false)->after('label_dy');
        });

        // modo livre: o x/y já é o ícone
        DB::table('patch_panel_sala')->where('label_position', 'livre')->update(['ancora_icone' => true]);

        foreach (DB::table('plantas')->whereNotNull('escala_marcadores')->where('escala_marcadores', '!=', 1)->get(['id', 'escala_marcadores']) as $p) {
            $k = (float) $p->escala_marcadores;
            $fonte = fn ($fs) => max(2, min(50, (int) round(($fs ?: 12) * $k)));
            foreach (DB::table('patch_panel_sala')->where('planta_id', $p->id)->get(['id', 'fontsize']) as $m) {
                DB::table('patch_panel_sala')->where('id', $m->id)->update(['fontsize' => $fonte($m->fontsize)]);
            }
            foreach (DB::table('salas')->where('planta_id', $p->id)->get(['id', 'fontsize']) as $s) {
                DB::table('salas')->where('id', $s->id)->update(['fontsize' => $fonte($s->fontsize)]);
            }
            DB::table('plantas')->where('id', $p->id)->update(['escala_marcadores' => 1]);
        }
    }

    public function down(): void
    {
        Schema::table('patch_panel_sala', function (Blueprint $table) {
            $table->dropColumn('ancora_icone');
        });
        Schema::table('salas', function (Blueprint $table) {
            $table->dropColumn(['label_position', 'label_dx', 'label_dy', 'ancora_icone']);
        });
    }
};
