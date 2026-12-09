<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Alguns bancos importados perderam as chaves primárias e o
     * AUTO_INCREMENT das tabelas. Sem isso, os CRUDs do painel falham
     * ao inserir novos registros. A migration só age quando o problema
     * existe, então é segura em bancos já corretos.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        $tables = [
            'users',
            'posts',
            'cat_post',
            'configuracoes',
            'newsletter',
            'newsletter_cat',
            'parceiros',
            'parceiro_gbs',
            'post_gb',
            'slides',
            'templates',
            'failed_jobs',
            'personal_access_tokens',
        ];

        foreach ($tables as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $columns = DB::select("SHOW COLUMNS FROM `{$table}` LIKE 'id'");

            if (empty($columns)) {
                continue;
            }

            $column = $columns[0];

            if ($column->Key === 'PRI' && str_contains((string) $column->Extra, 'auto_increment')) {
                continue;
            }

            if (DB::table($table)->select('id')->groupBy('id')->havingRaw('COUNT(*) > 1')->exists()) {
                continue;
            }

            DB::statement("ALTER TABLE `{$table}` MODIFY `id` {$column->Type} NOT NULL AUTO_INCREMENT PRIMARY KEY");
        }
    }

    public function down(): void
    {
        // Não removemos as chaves primárias: elas são necessárias para o app.
    }
};
