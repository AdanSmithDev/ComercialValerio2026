<?php

namespace App\Http\Resources\Api;

use App\Domain\Catalog\ProductType;
use App\Models\Product;
use App\Models\ProductPresentation;
use App\Models\ProductSize;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type->value,
            'category' => ['id' => $this->category_id, 'name' => $this->category->name ?? ''],
            'unit' => $this->unit,
            'stock' => (string) BigDecimal::of($this->stock())->toScale(4),
            'standard_price' => $this->standard_price,
            'wholesale' => $this->wholesale_enabled && $this->type !== ProductType::Fractional
                ? ['minimum_quantity' => $this->wholesale_min_quantity, 'price' => $this->wholesale_price]
                : null,
            'sizes' => $this->when($this->relationLoaded('presentations'), fn () => $this->sizes
                ->where('is_active', true)->sortBy('size')->values()->map(
                    static fn (ProductSize $size): array => ['id' => $size->id, 'label' => $size->size, 'stock' => $size->stock],
                )),
            'presentations' => $this->whenLoaded('presentations', fn () => $this->presentations
                ->where('is_active', true)->sortBy('base_quantity', SORT_NUMERIC)->values()->map(
                    static fn (ProductPresentation $presentation): array => [
                        'id' => $presentation->id, 'base_quantity' => $presentation->base_quantity, 'price' => $presentation->price,
                    ],
                )),
        ];
    }
}
