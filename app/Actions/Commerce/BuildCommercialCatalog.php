<?php

namespace App\Actions\Commerce;

use App\Domain\Catalog\ProductStatus;
use App\Domain\Catalog\ProductType;
use App\Models\Product;
use App\Models\ProductPresentation;
use App\Models\ProductSize;
use Illuminate\Database\Eloquent\Builder;

/**
 * @phpstan-type CatalogProduct array{id: int, name: string, categoryId: int, category: string, type: string, unit: string, stock: string, referenceImage: ?string, wholesalePrice: ?string, wholesaleMinimum: ?int, options: list<array{id: int, label: string, price: string, base: string, stock: string}>}
 */
class BuildCommercialCatalog
{
    /**
     * @param  list<int>  $reservedIds
     * @return list<CatalogProduct>
     */
    public function handle(?string $orderType = null, array $reservedIds = []): array
    {
        $catalog = Product::query()->whereRelation('category', 'is_active', true)
            ->where(static fn (Builder $query) => $query->withoutArchived()
                ->when($reservedIds !== [], static fn (Builder $query) => $query->orWhereKey($reservedIds)))
            ->with(['category:id,name', 'sizes', 'presentations']);

        if ($orderType !== null) {
            $catalog->where('for_order', true)->where('order_type', $orderType);
        }

        if ($orderType === 'Special') {
            $catalog->where('wholesale_enabled', true)->where('status', '!=', ProductStatus::InactiveManual->value);
        } else {
            $catalog->where(static function (Builder $query) use ($reservedIds): void {
                $query->where('status', ProductStatus::Active->value);
                if ($reservedIds !== []) {
                    $query->orWhere(static fn (Builder $reserved) => $reserved->whereKey($reservedIds)
                        ->where('status', ProductStatus::InactiveThreshold->value));
                }
            });
        }

        return array_values($catalog->orderBy('name_key')->orderBy('id')->get()
            ->map($this->product(...))->values()->all());
    }

    /**
     * @return CatalogProduct
     */
    private function product(Product $product): array
    {
        $price = (string) $product->standard_price;
        $stock = $product->stock();
        $options = match ($product->type) {
            ProductType::Fixed => [['id' => 0, 'label' => $product->unit, 'price' => $price, 'base' => '1', 'stock' => $stock]],
            ProductType::Clothing => $product->sizes->where('is_active', true)->sortBy('size')
                ->map(static fn (ProductSize $size): array => [
                    'id' => $size->id, 'label' => 'Talla '.$size->size,
                    'price' => $price, 'base' => '1', 'stock' => (string) $size->stock,
                ])->all(),
            ProductType::Fractional => $product->presentations->where('is_active', true)->sortBy('base_quantity')
                ->map(static fn (ProductPresentation $presentation): array => [
                    'id' => $presentation->id,
                    'label' => rtrim(rtrim($presentation->base_quantity, '0'), '.').' '.$product->unit,
                    'price' => $presentation->price, 'base' => $presentation->base_quantity, 'stock' => $stock,
                ])->all(),
        };

        return [
            'id' => $product->id,
            'name' => $product->name,
            'categoryId' => $product->category_id,
            'category' => $product->category->name ?? '',
            'type' => $product->type->value,
            'unit' => $product->unit,
            'stock' => $stock,
            'referenceImage' => $product->referenceImageUrl(),
            'wholesalePrice' => $product->wholesale_enabled ? (string) $product->wholesale_price : null,
            'wholesaleMinimum' => $product->wholesale_enabled ? (int) $product->wholesale_min_quantity : null,
            'options' => array_values($options),
        ];
    }
}
