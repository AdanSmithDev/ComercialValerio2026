<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const Tables = [
        'alertastock', 'bitacoralogin', 'categoria', 'cliente', 'comprobante',
        'detalletransaccion', 'empleado', 'estado', 'metodopago', 'movimientoinventario',
        'ordencompra', 'ordencomprapdf', 'pagotransaccion', 'parametrosistema', 'pedido',
        'persona', 'presentacion', 'producto', 'reporte', 'rol', 'tallastock',
        'tipomovimiento', 'tipoproducto', 'transaccion', 'venta',
    ];

    private const Functions = ['fn_esdnivalido(character)', 'fn_estado(character varying, character varying)'];

    private const ArchiveMarker = 'Comercials Valerio: retained legacy reference schema';

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $present = $this->referenceTablesIn('public');
        if ($present === []) {
            return;
        }

        if (count($present) !== count(self::Tables) || $this->schemaExists('valerio_legacy')) {
            throw new RuntimeException('The previous Valerio schema does not match the expected 25-table layout.');
        }

        DB::statement("SET LOCAL lock_timeout = '5s'");
        DB::statement('LOCK TABLE '.implode(', ', array_map(static fn (string $table): string => 'public.'.$table, self::Tables)).' IN ACCESS EXCLUSIVE MODE');
        foreach (self::Tables as $table) {
            if (DB::table('public.'.$table)->exists()) {
                throw new RuntimeException("The previous table $table contains data and needs an explicit migration map.");
            }
        }

        $this->assertLegacyFunctionsIn('public');
        $this->assertNoExternalForeignKeys();

        DB::statement('CREATE SCHEMA valerio_legacy');
        DB::statement("COMMENT ON SCHEMA valerio_legacy IS '".self::ArchiveMarker."'");
        foreach (self::Tables as $table) {
            DB::statement("ALTER TABLE public.$table SET SCHEMA valerio_legacy");
        }
        foreach (self::Functions as $function) {
            DB::statement("ALTER FUNCTION public.$function SET SCHEMA valerio_legacy");
        }
        DB::statement('ALTER FUNCTION valerio_legacy.fn_estado(character varying, character varying) SET search_path TO valerio_legacy, pg_catalog');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! $this->schemaExists('valerio_legacy')) {
            return;
        }

        $schema = DB::selectOne("SELECT obj_description(oid, 'pg_namespace') AS marker FROM pg_namespace WHERE nspname = 'valerio_legacy'");
        if ($schema->marker !== self::ArchiveMarker || count($this->referenceTablesIn('valerio_legacy')) !== count(self::Tables)
            || $this->referenceTablesIn('public') !== []) {
            throw new RuntimeException('The Valerio reference schema cannot be returned safely to public.');
        }

        $this->assertLegacyFunctionsIn('valerio_legacy');
        DB::statement('ALTER FUNCTION valerio_legacy.fn_estado(character varying, character varying) RESET search_path');
        foreach (self::Functions as $function) {
            DB::statement("ALTER FUNCTION valerio_legacy.$function SET SCHEMA public");
        }
        foreach (self::Tables as $table) {
            DB::statement("ALTER TABLE valerio_legacy.$table SET SCHEMA public");
        }
        DB::statement('DROP SCHEMA valerio_legacy');
    }

    /** @return list<string> */
    private function referenceTablesIn(string $schema): array
    {
        return DB::table('pg_catalog.pg_tables')->where('schemaname', $schema)
            ->whereIn('tablename', self::Tables)->pluck('tablename')->all();
    }

    private function schemaExists(string $schema): bool
    {
        return DB::table('pg_catalog.pg_namespace')->where('nspname', $schema)->exists();
    }

    private function assertLegacyFunctionsIn(string $schema): void
    {
        foreach (self::Functions as $function) {
            if (DB::selectOne('SELECT to_regprocedure(?) AS routine', [$schema.'.'.$function])->routine === null) {
                throw new RuntimeException("The previous schema is missing $function.");
            }
        }
    }

    private function assertNoExternalForeignKeys(): void
    {
        $foreignKeys = DB::select("
            SELECT source_schema.nspname AS source_schema, source.relname AS source_table,
                target_schema.nspname AS target_schema, target.relname AS target_table
            FROM pg_catalog.pg_constraint AS fk
            JOIN pg_catalog.pg_class AS source ON source.oid = fk.conrelid
            JOIN pg_catalog.pg_namespace AS source_schema ON source_schema.oid = source.relnamespace
            JOIN pg_catalog.pg_class AS target ON target.oid = fk.confrelid
            JOIN pg_catalog.pg_namespace AS target_schema ON target_schema.oid = target.relnamespace
            WHERE fk.contype = 'f'
        ");

        foreach ($foreignKeys as $key) {
            $sourceIsLegacy = $key->source_schema === 'public' && in_array($key->source_table, self::Tables, true);
            $targetIsLegacy = $key->target_schema === 'public' && in_array($key->target_table, self::Tables, true);
            if ($sourceIsLegacy !== $targetIsLegacy) {
                throw new RuntimeException('A foreign key links the previous and operational schemas.');
            }
        }
    }
};
