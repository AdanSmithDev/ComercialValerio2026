<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DO $$
            DECLARE
                key_sequence record;
                highest_id bigint;
                sequence_value bigint;
                sequence_called boolean;
            BEGIN
                FOR key_sequence IN
                    SELECT relation.relname AS table_name, key_column.attname AS column_name,
                        owned.sequence_name::regclass AS sequence_name
                    FROM pg_index AS pk
                    JOIN pg_class AS relation ON relation.oid = pk.indrelid
                    JOIN pg_namespace AS schema ON schema.oid = relation.relnamespace
                    JOIN pg_attribute AS key_column
                        ON key_column.attrelid = relation.oid AND key_column.attnum = pk.indkey[0]
                    CROSS JOIN LATERAL pg_get_serial_sequence(
                        format('%I.%I', schema.nspname, relation.relname), key_column.attname
                    ) AS owned(sequence_name)
                    JOIN pg_sequence AS options ON options.seqrelid = owned.sequence_name::regclass
                    WHERE schema.nspname = 'public' AND pk.indisprimary AND pk.indnkeyatts = 1
                        AND options.seqincrement = 1 AND NOT options.seqcycle
                    ORDER BY relation.relname
                LOOP
                    EXECUTE format('SELECT max(%I) FROM public.%I', key_sequence.column_name, key_sequence.table_name)
                        INTO highest_id;
                    IF highest_id IS NULL THEN CONTINUE; END IF;

                    EXECUTE format('SELECT last_value, is_called FROM %s', key_sequence.sequence_name)
                        INTO sequence_value, sequence_called;
                    IF highest_id < sequence_value OR (highest_id = sequence_value AND sequence_called) THEN
                        CONTINUE;
                    END IF;

                    -- Evita que una inserción concurrente invalide el máximo antes del reinicio.
                    EXECUTE format('LOCK TABLE public.%I IN SHARE ROW EXCLUSIVE MODE', key_sequence.table_name);
                    EXECUTE format('SELECT max(%I) FROM public.%I', key_sequence.column_name, key_sequence.table_name)
                        INTO highest_id;
                    EXECUTE format('SELECT last_value, is_called FROM %s', key_sequence.sequence_name)
                        INTO sequence_value, sequence_called;

                    IF highest_id > sequence_value OR (highest_id = sequence_value AND NOT sequence_called) THEN
                        EXECUTE format('ALTER SEQUENCE %s RESTART WITH %s', key_sequence.sequence_name, highest_id + 1);
                    END IF;
                END LOOP;
            END;
            $$;
            SQL);
    }

    public function down(): void
    {
        // Los identificadores emitidos después de la sincronización ya pueden estar en uso.
    }
};
