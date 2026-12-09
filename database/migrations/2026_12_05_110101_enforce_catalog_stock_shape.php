<?php

use Database\Migrations\RowChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/support/RowChecks.php';

return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->checks() as $table => $checks) {
            foreach ($checks as $name => $condition) {
                RowChecks::add($table, $name, $condition);
            }
        }

        $this->protectProductType();
    }

    public function down(): void
    {
        match (DB::getDriverName()) {
            'pgsql' => $this->dropPostgresProductTypeProtection(),
            'sqlite', 'sqlsrv' => DB::unprepared('DROP TRIGGER products_reject_type_change'),
            default => null,
        };

        foreach ($this->checks() as $table => $checks) {
            foreach (array_keys($checks) as $name) {
                RowChecks::drop($table, $name);
            }
        }
    }

    private function protectProductType(): void
    {
        switch (DB::getDriverName()) {
            case 'pgsql':
                DB::unprepared(<<<'SQL'
                    CREATE FUNCTION products_reject_type_change() RETURNS trigger LANGUAGE plpgsql AS $$
                    BEGIN RAISE EXCEPTION 'The product type is immutable.'; END;
                    $$
                    SQL);
                DB::unprepared(<<<'SQL'
                    CREATE TRIGGER products_reject_type_change BEFORE UPDATE OF type ON products
                    FOR EACH ROW WHEN (OLD.type <> NEW.type) EXECUTE FUNCTION products_reject_type_change()
                    SQL);
                break;
            case 'sqlsrv':
                DB::unprepared(<<<'SQL'
                    CREATE TRIGGER products_reject_type_change ON products AFTER UPDATE AS
                    BEGIN
                        SET NOCOUNT ON;
                        IF UPDATE(type) AND EXISTS (
                            SELECT 1 FROM inserted i JOIN deleted d ON i.id = d.id
                            WHERE i.type <> d.type
                        ) THROW 50001, 'The product type is immutable.', 1;
                    END
                    SQL);
                break;
            case 'sqlite':
                DB::unprepared(<<<'SQL'
                    CREATE TRIGGER products_reject_type_change BEFORE UPDATE OF type ON products
                    WHEN OLD.type <> NEW.type
                    BEGIN SELECT RAISE(ABORT, 'The product type is immutable.'); END
                    SQL);
                break;
        }
    }

    private function dropPostgresProductTypeProtection(): void
    {
        DB::unprepared('DROP TRIGGER products_reject_type_change ON products');
        DB::unprepared('DROP FUNCTION products_reject_type_change()');
    }

    /** @return array<string, array<string, string>> */
    private function checks(): array
    {
        $true = DB::getDriverName() === 'pgsql' ? 'TRUE' : '1';
        $false = DB::getDriverName() === 'pgsql' ? 'FALSE' : '0';

        return [
            'products' => [
                'products_type_allowed' => "type IN ('Fixed', 'Clothing', 'Fractional')",
                'products_status_allowed' => "status IN ('Active', 'InactiveManual', 'InactiveThreshold')",
                'products_stock_valid' => "stock_base >= 0 AND stock_threshold >= 0 AND lock_version >= 0
                    AND (type <> 'Clothing' OR stock_base = 0)",
                'products_price_valid' => "(type = 'Fractional' AND standard_price IS NULL)
                    OR (type <> 'Fractional' AND standard_price IS NOT NULL AND standard_price >= 0)",
                'products_wholesale_valid' => "(wholesale_enabled = $false AND wholesale_min_quantity IS NULL AND wholesale_price IS NULL)
                    OR (wholesale_enabled = $true AND standard_price IS NOT NULL
                        AND wholesale_min_quantity IS NOT NULL AND wholesale_min_quantity > 0
                        AND wholesale_price IS NOT NULL AND wholesale_price >= 0 AND wholesale_price < standard_price)",
                'products_order_eligibility_valid' => "(for_order = $false AND order_type IS NULL)
                    OR (for_order = $true AND order_type IS NOT NULL AND order_type IN ('Delivery', 'Special')
                        AND (order_type <> 'Special' OR wholesale_enabled = $true))",
            ],
            'product_sizes' => [
                'sizes_clothing_stock_valid' => "product_type = 'Clothing' AND stock >= 0
                    AND stock = CAST(stock AS BIGINT) AND lock_version >= 0 AND TRIM(size) <> ''",
            ],
            'product_presentations' => [
                'presentations_fractional_price_valid' => "product_type = 'Fractional' AND base_quantity > 0 AND price > 0",
            ],
        ];
    }
};
