<?php

use Database\Migrations\AppendOnly;
use Database\Migrations\RowChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/AppendOnly.php';
require_once __DIR__.'/support/RowChecks.php';

return new class extends Migration
{
    public function up(): void
    {
        RowChecks::add('inventory_movements', 'movements_quantity_valid',
            'quantity > 0 AND quantity = CAST(quantity AS BIGINT) AND base_quantity > 0 AND TRIM(unit) <> \'\'');
        RowChecks::add('inventory_movements', 'movements_variant_valid', "
            (product_type = 'Fixed' AND product_size_id IS NULL AND product_presentation_id IS NULL
                AND presentation_quantity IS NULL AND base_quantity = quantity)
            OR (product_type = 'Clothing' AND product_size_id IS NOT NULL AND product_presentation_id IS NULL
                AND presentation_quantity IS NULL AND base_quantity = quantity AND variant_label IS NOT NULL)
            OR (product_type = 'Fractional' AND product_size_id IS NULL AND product_presentation_id IS NOT NULL
                AND presentation_quantity IS NOT NULL AND presentation_quantity > 0 AND variant_label IS NOT NULL
                AND ROUND(base_quantity, 4) = ROUND(quantity * presentation_quantity, 4))");
        RowChecks::add('inventory_movements', 'movements_reason_required',
            "type NOT IN ('Adjustment', 'Cancellation') OR (reason IS NOT NULL AND TRIM(reason) <> '')");
        RowChecks::add('stock_alerts', 'alerts_below_threshold', 'stock_base >= 0 AND stock_threshold > stock_base');
        RowChecks::add('stock_alerts', 'alerts_processing_valid',
            '(processed_at IS NULL AND processed_by IS NULL) OR processed_at >= created_at AND processed_at IS NOT NULL');

        if (in_array(DB::getDriverName(), ['pgsql', 'sqlsrv', 'sqlite'], true)) {
            DB::statement('CREATE UNIQUE INDEX stock_alerts_pending_product_unique ON stock_alerts (product_id) WHERE processed_at IS NULL');
        }

        AppendOnly::add('inventory_movements');
    }

    public function down(): void
    {
        AppendOnly::drop('inventory_movements');

        if (in_array(DB::getDriverName(), ['pgsql', 'sqlsrv', 'sqlite'], true)) {
            Schema::table('stock_alerts', static function (Blueprint $table): void {
                $table->dropIndex('stock_alerts_pending_product_unique');
            });
        }

        RowChecks::drop('stock_alerts', 'alerts_processing_valid');
        RowChecks::drop('stock_alerts', 'alerts_below_threshold');
        RowChecks::drop('inventory_movements', 'movements_reason_required');
        RowChecks::drop('inventory_movements', 'movements_variant_valid');
        RowChecks::drop('inventory_movements', 'movements_quantity_valid');
    }
};
