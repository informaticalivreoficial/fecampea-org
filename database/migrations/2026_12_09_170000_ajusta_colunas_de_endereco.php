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

            DB::statement("ALTER TABLE `{$table}` MODIFY `uf` VARCHAR(2) NULL, MODIFY `cidade` VARCHAR(120) NULL");

            // IDs antigos de estados/cidades não fazem mais sentido sem as
            // tabelas de referência. Limpa apenas valores numéricos.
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
