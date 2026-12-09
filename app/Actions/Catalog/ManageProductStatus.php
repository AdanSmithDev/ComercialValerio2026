<?php

namespace App\Actions\Catalog;

use App\Actions\Inventory\EvaluateStockThreshold;
use App\Domain\Catalog\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageProductStatus
{
    public function __construct(private readonly EvaluateStockThreshold $threshold) {}

    /** RF-025 / CU-25 and BR-014. */
    public function handle(Product $product, bool $active, int $version): void
    {
        DB::transaction(function () use ($product, $active, $version): void {
            $category = Category::query()->whereKey($product->category_id)->lockForUpdate()->firstOrFail();
            $current = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();

            if ($current->lock_version !== $version || $current->category_id !== $product->category_id) {
                throw ValidationException::withMessages(['product' => 'El producto cambió. Vuelve a abrir la confirmación.']);
            }

            if ($active) {
                $category->update(['is_active' => true]);
            } else {
                $current->sizes()->where('is_active', true)->update(['is_active' => false]);
                $current->presentations()->where('is_active', true)->update(['is_active' => false]);
            }

            $current->update([
                'status' => $active ? ProductStatus::Active : ProductStatus::InactiveManual,
                'suspended_by_category' => false,
                'ignore_threshold_until_zero' => $active && $current->ignore_threshold_until_zero,
                'lock_version' => $current->lock_version + 1,
            ]);

            $this->threshold->handle($current);
        }, 3);
    }
}
