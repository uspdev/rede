<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * O AP passa a ser um equipamento (MAC/IP) de uma das redes do seu tipo de AP.
     *
     *  1. tipos_ap ganha redes associadas (rede_tipo_ap).
     *  2. aps.equipamento_id: cada AP já cadastrado é ligado ao equipamento com o mesmo
     *     patrimônio (campo patrimônio ou nome do AP) ou com o MAC que aparecer no nome/patrimônio.
     *     Só vale quando a busca encontra exatamente um equipamento ainda não usado por outro AP.
     *  3. APs sem equipamento encontrado são apagados.
     *  4. As redes dos equipamentos encontrados são associadas ao tipo de cada AP.
     *  5. Saem de aps: nome, patrimonio e o cabeamento (patch panel/switch e portas).
     *     Ficam rádio, instalação, posição na planta, prédio e comentário.
     */
    public function up(): void
    {
        Schema::create('rede_tipo_ap', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipo_ap_id')->constrained('tipos_ap')->cascadeOnDelete();
            $table->foreignId('rede_id')->constrained('redes')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['tipo_ap_id', 'rede_id']);
        });

        Schema::table('aps', function (Blueprint $table) {
            $table->foreignId('equipamento_id')->nullable()->after('id');
        });

        $usados = [];
        foreach (DB::table('aps')->orderBy('id')->get() as $ap) {
            $equipamento = $this->encontrarEquipamento($ap, $usados);
            if ($equipamento) {
                $usados[$equipamento->id] = true;
                DB::table('aps')->where('id', $ap->id)->update(['equipamento_id' => $equipamento->id]);
                if ($equipamento->rede_id) {
                    DB::table('rede_tipo_ap')->insertOrIgnore([
                        'tipo_ap_id' => $ap->tipo_ap_id,
                        'rede_id' => $equipamento->rede_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        DB::table('aps')->whereNull('equipamento_id')->delete();

        Schema::table('aps', function (Blueprint $table) {
            $table->dropForeign(['patch_panel_id']);
            $table->dropForeign(['network_switch_id']);
            $table->dropUnique(['patch_panel_id', 'porta_patch_panel']);
            $table->dropUnique(['network_switch_id', 'porta_switch']);
            $table->dropUnique(['patrimonio']);
        });

        Schema::table('aps', function (Blueprint $table) {
            $table->dropColumn(['nome', 'patrimonio', 'patch_panel_id', 'porta_patch_panel', 'network_switch_id', 'porta_switch']);
            $table->foreignId('equipamento_id')->nullable(false)->change();
        });

        Schema::table('aps', function (Blueprint $table) {
            // um equipamento é no máximo um AP; apagar o equipamento apaga o AP
            $table->unique('equipamento_id');
            $table->foreign('equipamento_id')->references('id')->on('equipamentos')->cascadeOnDelete();
        });
    }

    private function encontrarEquipamento(object $ap, array $usados): ?object
    {
        $candidatos = collect();
        foreach ([$ap->patrimonio, $ap->nome] as $valor) {
            $valor = trim((string) $valor);
            if ($valor === '') {
                continue;
            }
            $candidatos = $candidatos->merge(DB::table('equipamentos')->where('patrimonio', $valor)->get(['id', 'rede_id']));
            if (preg_match('/([0-9A-F]{2}[:-]){5}[0-9A-F]{2}/i', $valor, $m)) {
                $mac = strtolower(str_replace('-', ':', $m[0]));
                $candidatos = $candidatos->merge(DB::table('equipamentos')->whereRaw('lower(macaddress) = ?', [$mac])->get(['id', 'rede_id']));
            }
        }
        $candidatos = $candidatos->unique('id')->reject(fn ($e) => isset($usados[$e->id]));

        return $candidatos->count() === 1 ? $candidatos->first() : null;
    }

    /**
     * Volta a estrutura antiga. Nome e patrimônio são refeitos a partir do equipamento;
     * os APs apagados e o cabeamento não voltam.
     */
    public function down(): void
    {
        Schema::table('aps', function (Blueprint $table) {
            $table->string('nome')->nullable()->after('id');
            $table->string('patrimonio', 30)->nullable()->unique()->after('nome');
            $table->foreignId('patch_panel_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('porta_patch_panel')->nullable();
            $table->foreignId('network_switch_id')->nullable()->constrained('network_switches')->nullOnDelete();
            $table->unsignedSmallInteger('porta_switch')->nullable();
            $table->unique(['patch_panel_id', 'porta_patch_panel']);
            $table->unique(['network_switch_id', 'porta_switch']);
        });

        foreach (DB::table('aps')->join('equipamentos', 'equipamentos.id', '=', 'aps.equipamento_id')
                     ->get(['aps.id', 'equipamentos.patrimonio', 'equipamentos.macaddress']) as $ap) {
            DB::table('aps')->where('id', $ap->id)->update([
                'nome' => $ap->patrimonio ?: $ap->macaddress,
                'patrimonio' => $ap->patrimonio ? substr($ap->patrimonio, 0, 30) : null,
            ]);
        }

        Schema::table('aps', function (Blueprint $table) {
            $table->dropForeign(['equipamento_id']);
            $table->dropUnique(['equipamento_id']);
            $table->dropColumn('equipamento_id');
        });

        Schema::dropIfExists('rede_tipo_ap');
    }
};
