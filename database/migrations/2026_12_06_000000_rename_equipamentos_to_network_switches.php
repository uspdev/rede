<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Renomeia a tabela `equipamentos` (que só guardava switches) para `network_switches`,
     * liberando o nome `equipamentos` / model Equipamento para outro uso.
     *
     *   equipamentos                    → network_switches
     *   conexoes.equipamento_id         → conexoes.network_switch_id
     *   conexoes.porta_equipamento      → conexoes.porta_switch
     *   portas_switch.equipamento_id    → portas_switch.network_switch_id
     *   aps.equipamento_id              → aps.network_switch_id
     *
     * As FKs e índices são recriados com os nomes novos: no MySQL/MariaDB o nome de uma
     * constraint é único no banco todo, então manter `equipamentos_rack_id_foreign` impediria
     * uma futura tabela `equipamentos` de criar a própria FK com esse nome.
     *
     * Os dados são preservados (só renomeia). DDL no MariaDB não é transacional, então cada
     * passo confere o estado atual antes de agir: se a migration parar no meio, basta rodar
     * `php artisan migrate` de novo que ela continua de onde parou.
     */
    public function up(): void
    {
        $this->trocar(
            de: 'equipamentos',
            para: 'network_switches',
            filhas: [
                'conexoes' => [
                    'colunas' => ['equipamento_id' => 'network_switch_id', 'porta_equipamento' => 'porta_switch'],
                    'unique' => ['network_switch_id', 'porta_switch'],
                    'on_delete' => 'cascade',
                ],
                'portas_switch' => [
                    'colunas' => ['equipamento_id' => 'network_switch_id'],
                    'unique' => ['network_switch_id', 'porta'],
                    'on_delete' => 'cascade',
                ],
                'aps' => [
                    'colunas' => ['equipamento_id' => 'network_switch_id'],
                    'unique' => ['network_switch_id', 'porta_switch'],
                    'on_delete' => 'set null',
                ],
            ],
        );
    }

    public function down(): void
    {
        $this->trocar(
            de: 'network_switches',
            para: 'equipamentos',
            filhas: [
                'conexoes' => [
                    'colunas' => ['network_switch_id' => 'equipamento_id', 'porta_switch' => 'porta_equipamento'],
                    'unique' => ['equipamento_id', 'porta_equipamento'],
                    'on_delete' => 'cascade',
                ],
                'portas_switch' => [
                    'colunas' => ['network_switch_id' => 'equipamento_id'],
                    'unique' => ['equipamento_id', 'porta'],
                    'on_delete' => 'cascade',
                ],
                'aps' => [
                    'colunas' => ['network_switch_id' => 'equipamento_id'],
                    'unique' => ['equipamento_id', 'porta_switch'],
                    'on_delete' => 'set null',
                ],
            ],
        );
    }

    /** FKs próprias da tabela de switches: coluna → tabela referenciada */
    private const FKS_PROPRIAS = [
        'rack_id' => 'racks',
        'modelo_switch_id' => 'modelo_switches',
        'user_id' => 'users',
    ];

    /**
     * Leva o banco ao estado final desejado, qualquer que seja o ponto de partida
     * (nada feito, tudo feito ou parado no meio).
     */
    private function trocar(string $de, string $para, array $filhas): void
    {
        // 1. Solta as FKs das filhas que apontam para a tabela, salvo as que já têm o nome final.
        foreach ($filhas as $filha => $cfg) {
            $fkNova = reset($cfg['colunas']);
            $colunasFk = [[array_key_first($cfg['colunas'])], [$fkNova]];
            $this->dropForeignsExceto($filha, $colunasFk, $this->nome($filha, [$fkNova], 'foreign'));
        }

        // 2. Renomeia a tabela e põe nas FKs/índices próprios os nomes da tabela nova.
        if (Schema::hasTable($de) && !Schema::hasTable($para)) {
            Schema::rename($de, $para);
        }

        foreach (self::FKS_PROPRIAS as $coluna => $referencia) {
            $esperado = $this->nome($para, [$coluna], 'foreign');
            $this->dropForeignsExceto($para, [[$coluna]], $esperado);
            $this->dropIndexesExceto($para, [[$coluna]], $esperado);
            if (!$this->hasForeign($para, $esperado)) {
                Schema::table($para, fn (Blueprint $t) => $t->foreign($coluna)->references('id')->on($referencia));
            }
        }

        $esperado = $this->nome($para, ['hostname'], 'unique');
        $this->dropIndexesExceto($para, [['hostname']], $esperado);
        if (!$this->hasIndex($para, $esperado)) {
            Schema::table($para, fn (Blueprint $t) => $t->unique('hostname'));
        }

        // 3. Renomeia as colunas das filhas e recria unique + FK com os nomes finais.
        foreach ($filhas as $filha => $cfg) {
            $uniqueNovo = $cfg['unique'];
            $fkNova = reset($cfg['colunas']);

            // renomear a coluna mantém o índice: depois dos renames o unique antigo está sobre as colunas novas
            foreach ($cfg['colunas'] as $antiga => $nova) {
                if (Schema::hasColumn($filha, $antiga) && !Schema::hasColumn($filha, $nova)) {
                    Schema::table($filha, fn (Blueprint $t) => $t->renameColumn($antiga, $nova));
                }
            }

            $esperado = $this->nome($filha, $uniqueNovo, 'unique');
            $this->dropIndexesExceto($filha, [$uniqueNovo], $esperado);
            if (!$this->hasIndex($filha, $esperado)) {
                Schema::table($filha, fn (Blueprint $t) => $t->unique($uniqueNovo));
            }

            if (!$this->hasForeign($filha, $this->nome($filha, [$fkNova], 'foreign'))) {
                Schema::table($filha, function (Blueprint $t) use ($fkNova, $para, $cfg) {
                    $fk = $t->foreign($fkNova)->references('id')->on($para);
                    $cfg['on_delete'] === 'cascade' ? $fk->cascadeOnDelete() : $fk->nullOnDelete();
                });
            }
        }
    }

    /** Nome que o Laravel dá a um índice/FK (o mesmo de $table->unique()/foreign()). */
    private function nome(string $tabela, array $colunas, string $tipo): string
    {
        return strtolower(str_replace(['-', '.'], '_', $tabela . '_' . implode('_', $colunas) . '_' . $tipo));
    }

    /** Remove as FKs sobre qualquer um dos conjuntos de colunas, menos a que tem o nome $manter. */
    private function dropForeignsExceto(string $tabela, array $conjuntos, string $manter): void
    {
        foreach (Schema::getForeignKeys($tabela) as $fk) {
            if ($fk['name'] !== $manter && in_array($fk['columns'], $conjuntos, true)) {
                Schema::table($tabela, fn (Blueprint $t) => $t->dropForeign($fk['name']));
            }
        }
    }

    /**
     * Remove os índices (não primários) sobre qualquer um dos conjuntos de colunas, menos o que
     * tem o nome $manter. Chamar depois de soltar as FKs que dependem deles.
     */
    private function dropIndexesExceto(string $tabela, array $conjuntos, string $manter): void
    {
        foreach (Schema::getIndexes($tabela) as $indice) {
            if (!$indice['primary'] && $indice['name'] !== $manter && in_array($indice['columns'], $conjuntos, true)) {
                Schema::table($tabela, fn (Blueprint $t) => $indice['unique']
                    ? $t->dropUnique($indice['name'])
                    : $t->dropIndex($indice['name']));
            }
        }
    }

    private function hasForeign(string $tabela, string $nome): bool
    {
        return collect(Schema::getForeignKeys($tabela))->contains('name', $nome);
    }

    private function hasIndex(string $tabela, string $nome): bool
    {
        return collect(Schema::getIndexes($tabela))->contains('name', $nome);
    }
};
