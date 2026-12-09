<?php

namespace Database\Migrations;

use Illuminate\Support\Facades\DB;

final class AppendOnly
{
    /** @param list<string> $alternateKey */
    public static function add(string $table, array $alternateKey = []): void
    {
        $connection = DB::connection();
        $tableName = $connection->getQueryGrammar()->wrapTable($table);
        $trigger = $table.'_reject_mutation';
        $function = $table.'_reject_mutation';

        switch ($connection->getDriverName()) {
            case 'pgsql':
                $connection->unprepared(
                    "CREATE FUNCTION $function() RETURNS trigger LANGUAGE plpgsql AS \$body\$
                     BEGIN RAISE EXCEPTION '$table is append-only.'; END; \$body\$"
                );
                $connection->unprepared(
                    "CREATE TRIGGER $trigger BEFORE UPDATE OR DELETE OR TRUNCATE ON $tableName
                     FOR EACH STATEMENT EXECUTE FUNCTION $function()"
                );
                break;
            case 'sqlsrv':
                $connection->unprepared(
                    "CREATE TRIGGER $trigger ON $tableName INSTEAD OF UPDATE, DELETE AS
                     BEGIN SET NOCOUNT ON;
                         IF EXISTS (SELECT 1 FROM deleted) RAISERROR ('$table is append-only.', 16, 1);
                     END"
                );
                break;
            case 'sqlite':
                foreach (['update', 'delete'] as $event) {
                    $connection->unprepared(
                        "CREATE TRIGGER {$trigger}_{$event} BEFORE $event ON $tableName
                         BEGIN SELECT RAISE(ABORT, '$table is append-only.'); END"
                    );
                }
                $columns = array_map($connection->getQueryGrammar()->wrap(...), $alternateKey);
                $duplicate = 'id = NEW.id';
                if ($columns !== []) {
                    $criteria = array_map(static fn (string $column): string => "$column = NEW.$column", $columns);
                    $duplicate .= ' OR ('.implode(' AND ', $criteria).')';
                }
                $connection->unprepared(
                    "CREATE TRIGGER {$trigger}_replace BEFORE INSERT ON $tableName
                     WHEN EXISTS (SELECT 1 FROM $tableName WHERE $duplicate)
                     BEGIN SELECT RAISE(ABORT, '$table is append-only.'); END"
                );
                break;
        }
    }

    public static function drop(string $table): void
    {
        $connection = DB::connection();
        $tableName = $connection->getQueryGrammar()->wrapTable($table);
        $trigger = $table.'_reject_mutation';

        switch ($connection->getDriverName()) {
            case 'pgsql':
                $connection->statement("DROP TRIGGER $trigger ON $tableName");
                $connection->statement("DROP FUNCTION $trigger()");
                break;
            case 'sqlsrv':
                $connection->statement("DROP TRIGGER $trigger");
                break;
            case 'sqlite':
                foreach (['update', 'delete', 'replace'] as $event) {
                    $connection->statement("DROP TRIGGER {$trigger}_{$event}");
                }
                break;
        }
    }
}
