<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** DP-010, BR-012, BR-050. */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ([
            ['access_logs', 'user_id', 'users'],
            ['customers', 'person_id', 'people'],
            ['users', 'person_id', 'people'],
        ] as [$table, $column, $parent]) {
            $name = "{$table}_{$column}_foreign";
            $policy = DB::scalar(
                "SELECT confdeltype FROM pg_catalog.pg_constraint WHERE conrelid = CAST(? AS regclass) AND conname = ? AND contype = 'f'",
                ['public.'.$table, $name],
            );

            if ($policy === 'a') {
                continue;
            }

            if ($policy !== 'r') {
                throw new RuntimeException("Política de borrado inesperada en {$name}.");
            }

            Schema::table('public.'.$table, static function (Blueprint $blueprint) use ($column, $name, $parent): void {
                $blueprint->dropForeign($name);
                $blueprint->foreign($column, $name)->references('id')->on('public.'.$parent)->noActionOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Las tres claves conservan la definición de sus migraciones originales.
    }
};
