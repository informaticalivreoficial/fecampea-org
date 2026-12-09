<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * As cidades e estados deixaram de ser tabelas locais: o endereço
     * passou a ser preenchido pela API do ViaCEP. As colunas antigas
     * guardavam IDs inteiros; agora guardam a sigla da UF e o nome da
     * cidade.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        foreach (['users', 'parceiros', 'configuracoes'] as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            // Bancos antigos ainda podem ter as tabelas de cidades/estados.
            // Nesse caso, converte os IDs para nome da cidade e sigla da UF
            // antes de alterar o tipo das colunas, preservando o endereço.
            if (Schema::hasTable('cidades') && Schema::hasColumn('cidades', 'cidade_id')) {
                DB::statement("
                    UPDATE `{$table}` t
                    INNER JOIN `cidades` c ON c.cidade_id = t.cidade
                    SET t.cidade = c.cidade_nome
                ");
            }

            if (Schema::hasTable('estados') && Schema::hasColumn('estados', 'estado_id')) {
                DB::statement("
                    UPDATE `{$table}` t
                    INNER JOIN `estados` e ON e.estado_id = t.uf
                    SET t.uf = e.estado_uf
                ");
            }

            DB::statement("ALTER TABLE `{$table}` MODIFY `uf` VARCHAR(2) NULL, MODIFY `cidade` VARCHAR(120) NULL");

            // Valores numéricos que não puderam ser convertidos perdem o
            // sentido sem as tabelas de referência.
            DB::table($table)->whereRaw('`uf` REGEXP "^[0-9]+$"')->update(['uf' => null]);
            DB::table($table)->whereRaw('`cidade` REGEXP "^[0-9]+$"')->update(['cidade' => null]);
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        foreach (['users', 'parceiros', 'configuracoes'] as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            DB::table($table)->whereNotNull('uf')->update(['uf' => null]);
            DB::table($table)->whereNotNull('cidade')->update(['cidade' => null]);

            DB::statement("ALTER TABLE `{$table}` MODIFY `uf` INT NULL, MODIFY `cidade` INT NULL");
        }
    }
};
