<?php

use Database\Migrations\RowChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/RowChecks.php';

return new class extends Migration
{
    /** BR-016, BR-019, BR-030 / RF-029, RF-039. */
    public function up(): void
    {
        RowChecks::add('products', 'products_fixed_stock_integral',
            "type <> 'Fixed' OR stock_base = CAST(stock_base AS BIGINT)");
        RowChecks::add('customers', 'customers_generic_active',
            'CAST(is_generic AS INTEGER) = 0 OR CAST(is_active AS INTEGER) = 1');

        Schema::table('inventory_movements', static function (Blueprint $table): void {
            $table->index(['type', 'created_at', 'id'], 'movements_type_date_index');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE INDEX stock_alerts_processing_order_index
                ON public.stock_alerts ((processed_at IS NOT NULL), id DESC);

            CREATE FUNCTION public.protect_generic_customer()
            RETURNS trigger LANGUAGE plpgsql SET search_path = pg_catalog, public, pg_temp AS $$
            BEGIN
                IF TG_OP = 'DELETE' OR NOT NEW.is_generic OR NEW.person_id <> OLD.person_id THEN
                    RAISE EXCEPTION 'El cliente genérico conserva su identidad y su registro' USING ERRCODE = '23514';
                END IF;
                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER customers_protect_generic
                BEFORE DELETE OR UPDATE OF is_generic, person_id ON public.customers
                FOR EACH ROW WHEN (OLD.is_generic) EXECUTE FUNCTION public.protect_generic_customer();
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                DROP TRIGGER customers_protect_generic ON public.customers;
                DROP FUNCTION public.protect_generic_customer();
                DROP INDEX public.stock_alerts_processing_order_index;
                SQL);
        }

        Schema::table('inventory_movements', static function (Blueprint $table): void {
            $table->dropIndex('movements_type_date_index');
        });

        RowChecks::drop('customers', 'customers_generic_active');
        RowChecks::drop('products', 'products_fixed_stock_integral');
    }
};
