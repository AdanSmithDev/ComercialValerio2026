<?php

namespace App\Actions\Catalog;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteProduct
{
    /** @return list<string> */
    public function dependencies(Product $product): array
    {
        $id = $product->getKey();
        $dependencies = [];

        foreach (['inventory_movements' => 'movimientos de inventario', 'transaction_items' => 'transacciones', 'stock_alerts' => 'alertas de stock'] as $table => $description) {
            if (DB::table($table)->where('product_id', $id)->exists()) {
                $dependencies[] = $description;
            }
        }

        return $dependencies;
    }

    public function variantUsed(string $column, Model $variant): bool
    {
        return DB::table('inventory_movements')->where($column, $variant->getKey())->exists()
            || DB::table('transaction_items')->where($column, $variant->getKey())->exists();
    }

    /** RF-026 / CU-26. */
    public function handle(Product $product): void
    {
        DB::transaction(function () use ($product): void {
            $current = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            $dependencies = $this->dependencies($current);

            if ($dependencies !== []) {
                throw ValidationException::withMessages([
                    'product' => 'El producto tiene registros asociados en '.implode(', ', $dependencies).'.',
                ]);
            }

            $current->sizes()->delete();
            $current->presentations()->delete();
            $current->delete();
        }, 3);
    }
}
