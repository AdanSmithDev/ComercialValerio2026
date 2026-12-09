<?php

namespace App\Actions\Inventory;

use App\Domain\Catalog\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcessStockAlert
{
    /** RF-039 / BR-024, BR-051. */
    public function handle(Product $product, User $actor, int $version): void
    {
        DB::transaction(static function () use ($product, $actor, $version): void {
            $category = Category::query()->whereKey($product->category_id)->lockForUpdate()->firstOrFail();
            $current = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            if ($current->lock_version !== $version || $current->category_id !== $product->category_id
                || ! $category->is_active || $current->status !== ProductStatus::InactiveThreshold) {
                throw ValidationException::withMessages(['alert' => 'La alerta cambió o el producto fue desactivado.']);
            }

            if (BigDecimal::of($current->stock())->isZero()) {
                throw ValidationException::withMessages(['alert' => 'Registra un ingreso para procesar una alerta con stock cero.']);
            }

            $processed = DB::table('stock_alerts')->where('product_id', $current->getKey())->whereNull('processed_at')
                ->update(['processed_at' => InventoryTimestamp::format(now('UTC')), 'processed_by' => $actor->getKey()]);

            if ($processed !== 1) {
                throw ValidationException::withMessages(['alert' => 'La alerta ya fue procesada.']);
            }

            $current->update([
                'status' => ProductStatus::Active,
                'ignore_threshold_until_zero' => true,
                'lock_version' => $current->lock_version + 1,
            ]);
        }, 3);
    }
}
