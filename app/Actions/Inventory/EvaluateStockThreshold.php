<?php

namespace App\Actions\Inventory;

use App\Domain\Catalog\ProductStatus;
use App\Models\Product;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

class EvaluateStockThreshold
{
    /** BR-022, BR-023, BR-051. The caller holds the product lock. */
    public function handle(Product $product): void
    {
        if ($product->status === ProductStatus::InactiveManual) {
            return;
        }

        $stock = BigDecimal::of($product->stock());
        $pending = DB::table('stock_alerts')->where('product_id', $product->getKey())->whereNull('processed_at');

        if ($stock->isZero()) {
            $product->ignore_threshold_until_zero = false;
        }

        $below = $stock->isLessThan($product->stock_threshold) && ! $product->ignore_threshold_until_zero;
        $product->status = $below ? ProductStatus::InactiveThreshold : ProductStatus::Active;
        $product->save();

        if ($below && ! $pending->exists()) {
            DB::table('stock_alerts')->insert([
                'product_id' => $product->getKey(),
                'stock_base' => (string) $stock,
                'stock_threshold' => $product->stock_threshold,
                'created_at' => InventoryTimestamp::format(now('UTC')),
            ]);
        }

        if (! $below) {
            $pending->update(['processed_at' => InventoryTimestamp::format(now('UTC'))]);
        }
    }
}
