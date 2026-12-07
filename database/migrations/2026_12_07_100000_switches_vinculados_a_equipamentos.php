<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * O switch passa a ser um equipamento (MAC/IP) de uma das redes do seu modelo.
     *
     *  1. modelo_switches ganha redes associadas (rede_modelo_switch).
     *  2. network_switches.equipamento_id: cada switch já cadastrado é ligado ao equipamento
     *     com o mesmo patrimônio (o hostname é o patrimônio; compara só os dígitos, então
     *     "008.049686" acha "008049686") ou, não achando, com o mesmo IP.
     *     Só vale quando a busca encontra exatamente um equipamento ainda não usado por outro switch.
     *  3. Switches sem equipamento encontrado são apagados (com as portas e conexões deles).
     *  4. As redes dos equipamentos encontrados são associadas ao modelo de cada switch.
     *  5. Saem de network_switches: hostname e ip (vêm do equipamento).
     *
     * Num banco novo as tabelas estão vazias: só a estrutura muda.
     */
    public function up(): void
    {
        Schema::create('rede_modelo_switch', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modelo_switch_id')->constrained('modelo_switches')->cascadeOnDelete();
            $table->foreignId('rede_id')->constrained('redes')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['modelo_switch_id', 'rede_id']);
        });

        Schema::table('network_switches', function (Blueprint $table) {
            $table->foreignId('equipamento_id')->nullable()->after('id');
        });

        $usados = [];
        foreach (DB::table('network_switches')->orderBy('id')->get() as $switch) {
            $equipamento = $this->encontrarEquipamento($switch, $usados);
            if (!$equipamento) {
                continue;
            }
            $usados[$equipamento->id] = true;
            DB::table('network_switches')->where('id', $switch->id)->update(['equipamento_id' => $equipamento->id]);
            if ($equipamento->rede_id && $switch->modelo_switch_id) {
                DB::table('rede_modelo_switch')->insertOrIgnore([
                    'modelo_switch_id' => $switch->modelo_switch_id,
                    'rede_id' => $equipamento->rede_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // portas_switch e conexoes têm cascadeOnDelete para network_switches
        DB::table('network_switches')->whereNull('equipamento_id')->delete();

        Schema::table('network_switches', function (Blueprint $table) {
            $table->dropUnique(['hostname']);
        });

        Schema::table('network_switches', function (Blueprint $table) {
            $table->dropColumn(['hostname', 'ip']);
            $table->foreignId('equipamento_id')->nullable(false)->change();
        });

        Schema::table('network_switches', function (Blueprint $table) {
            // um equipamento é no máximo um switch; o equipamento não pode ser apagado enquanto for switch
            $table->unique('equipamento_id');
            $table->foreign('equipamento_id')->references('id')->on('equipamentos')->restrictOnDelete();
        });
    }

    private function encontrarEquipamento(object $switch, array $usados): ?object
    {
        $livre = fn ($lista) => $lista->unique('id')->reject(fn ($e) => isset($usados[$e->id]));

        // 1º pelo patrimônio (hostname), comparando só os dígitos
        $digitos = preg_replace('/\D/', '', (string) $switch->hostname);
        if (strlen($digitos) >= 6) {
            $candidatos = $livre(DB::table('equipamentos')
                ->whereRaw("REPLACE(REPLACE(REPLACE(patrimonio, '.', ''), '-', ''), ' ', '') = ?", [$digitos])
                ->get(['id', 'rede_id']));
            if ($candidatos->count() === 1) {
                return $candidatos->first();
            }
        }

        // 2º pelo IP
        $ip = trim((string) $switch->ip);
        if (filter_var($ip, FILTER_VALIDATE_IP) && $ip !== '0.0.0.0') {
            $candidatos = $livre(DB::table('equipamentos')->where('ip', $ip)->get(['id', 'rede_id']));
            if ($candidatos->count() === 1) {
                return $candidatos->first();
            }
        }

        return null;
    }

    /**
     * Volta a estrutura antiga. Hostname e IP são refeitos a partir do equipamento;
     * os switches apagados não voltam.
     */
    public function down(): void
    {
        Schema::table('network_switches', function (Blueprint $table) {
            $table->string('hostname')->nullable()->after('updated_at');
            $table->string('ip')->nullable()->after('hostname');
        });

        foreach (DB::table('network_switches')->join('equipamentos', 'equipamentos.id', '=', 'network_switches.equipamento_id')
                     ->get(['network_switches.id', 'equipamentos.patrimonio', 'equipamentos.macaddress', 'equipamentos.ip']) as $s) {
            DB::table('network_switches')->where('id', $s->id)->update([
                'hostname' => $s->patrimonio ?: $s->macaddress,
                'ip' => $s->ip ?: '0.0.0.0',
            ]);
        }

        Schema::table('network_switches', function (Blueprint $table) {
            $table->dropForeign(['equipamento_id']);
            $table->dropUnique(['equipamento_id']);
            $table->dropColumn('equipamento_id');
        });

        Schema::table('network_switches', function (Blueprint $table) {
            $table->string('hostname')->nullable(false)->unique()->change();
            $table->string('ip')->nullable(false)->change();
        });

        Schema::dropIfExists('rede_modelo_switch');
    }
};
