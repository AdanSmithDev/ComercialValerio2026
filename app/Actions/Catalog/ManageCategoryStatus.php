<?php

namespace App\Actions\Catalog;

use App\Actions\Inventory\EvaluateStockThreshold;
use App\Domain\Catalog\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class ManageCategoryStatus
{
    public function __construct(private readonly EvaluateStockThreshold $threshold) {}

    /** RF-016 / CU-16. Change category availability and its affected products atomically. */
    public function handle(Category $category, bool $isActive, bool $reactivateProducts): void
    {
        DB::transaction(function () use ($category, $isActive, $reactivateProducts): void {
            $current = Category::query()->whereKey($category->getKey())->lockForUpdate()->firstOrFail();

            if ($current->is_active === $isActive) {
                return;
            }

            $current->update(['is_active' => $isActive]);

            if (! $isActive) {
                $current->products()->where('status', '<>', ProductStatus::InactiveManual->value)->update([
                    'status' => ProductStatus::InactiveManual->value,
                    'suspended_by_category' => true,
                    'lock_version' => DB::raw('lock_version + 1'),
                ]);
            } elseif ($reactivateProducts) {
                $current->products()->where('suspended_by_category', true)->with('sizes')->lockForUpdate()
                    ->eachById(function (Product $product): void {
                        $product->fill([
                            'status' => ProductStatus::Active,
                            'suspended_by_category' => false,
                            'lock_version' => $product->lock_version + 1,
                        ]);
                        $this->threshold->handle($product);
                    });
            }
        }, 3);
    }
}
