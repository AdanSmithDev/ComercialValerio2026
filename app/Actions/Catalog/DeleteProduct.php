<?php

namespace App\Actions\Catalog;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

    public function variantUsed(Product $product, string $column, Model $variant): bool
    {
        $reference = ['product_id' => $product->getKey(), $column => $variant->getKey()];

        return DB::table('inventory_movements')->where($reference)->exists()
            || DB::table('transaction_items')->where($reference)->exists();
    }

    /** RF-026 / CU-26. */
    public function handle(Product $product): void
    {
        $imagePath = DB::transaction(function () use ($product): ?string {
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

            return $current->uploadedImagePath();
        }, 3);

        if ($imagePath !== null) {
            DB::afterCommit(static fn (): bool => Storage::disk('local')->delete($imagePath));
        }
    }
}
