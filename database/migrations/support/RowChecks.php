<?php

namespace Database\Migrations;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final class RowChecks
{
    public static function add(string $table, string $name, string $condition): void
    {
        $connection = DB::connection();
        $grammar = $connection->getSchemaGrammar();
        $tableName = $grammar->wrapTable($table);
        $constraintName = $grammar->wrap($name);

        if ($connection->getDriverName() !== 'sqlite') {
            $connection->statement("ALTER TABLE $tableName ADD CONSTRAINT $constraintName CHECK ($condition)");

            return;
        }

        if ($connection->table($table)->whereRaw("NOT ($condition)")->exists()) {
            throw new RuntimeException("Existing rows violate $name on $table.");
        }

        $columns = array_map($grammar->wrap(...), Schema::getColumnListing($table));
        $newRow = implode(', ', array_map(static fn (string $column): string => "NEW.$column AS $column", $columns));

        // SQLite cannot add a table CHECK with ALTER TABLE.
        foreach (['insert', 'update'] as $event) {
            $trigger = $grammar->wrap($name.'_'.$event);
            $connection->unprepared(
                "CREATE TRIGGER $trigger BEFORE $event ON $tableName
                 WHEN (SELECT NOT ($condition) FROM (SELECT $newRow) AS checked_row)
                 BEGIN SELECT RAISE(ABORT, 'CHECK $name'); END"
            );
        }
    }

    public static function drop(string $table, string $name): void
    {
        $connection = DB::connection();
        $grammar = $connection->getSchemaGrammar();

        if ($connection->getDriverName() === 'sqlite') {
            foreach (['insert', 'update'] as $event) {
                $connection->statement('DROP TRIGGER '.$grammar->wrap($name.'_'.$event));
            }

            return;
        }

        $connection->statement('ALTER TABLE '.$grammar->wrapTable($table).' DROP CONSTRAINT '.$grammar->wrap($name));
    }
}
