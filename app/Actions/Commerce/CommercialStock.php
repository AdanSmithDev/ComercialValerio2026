<?php

namespace App\Actions\Commerce;

use App\Actions\Inventory\EvaluateStockThreshold;
use App\Domain\Catalog\ProductStatus;
use App\Domain\Catalog\ProductType;
use App\Domain\Inventory\MovementType;
use App\Models\Product;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type Item array{product_id: int, product_type: string, product_name: string, category_name: string, product_size_id: ?int, product_presentation_id: ?int, variant_label: ?string, unit: string, quantity: int, presentation_quantity: ?string, base_quantity: string, unit_price: string, subtotal: string}
 */
class CommercialStock
{
    public function __construct(private readonly EvaluateStockThreshold $threshold) {}

    /** @return Item */
    public function snapshot(Product $product, ?int $variant, int $quantity, bool $special = false, bool $existingReservation = false): array
    {
        $category = $product->category;
        if ($category === null || ! $category->is_active || $product->status === ProductStatus::InactiveManual
            || ($category->archived_at !== null && ! $existingReservation)
            || ($product->status === ProductStatus::InactiveThreshold && ! $special && ! $existingReservation)) {
            throw new CommercialConflict('PRODUCT_UNAVAILABLE', 'lines', 'El producto '.$product->name.' ya no está disponible.');
        }

        $size = $product->type === ProductType::Clothing
            ? $product->sizes()->whereKey($variant)->where('is_active', true)->first() : null;
        $presentation = $product->type === ProductType::Fractional
            ? $product->presentations()->whereKey($variant)->where('is_active', true)->first() : null;

        if (match ($product->type) {
            ProductType::Fixed => $variant !== null,
            ProductType::Clothing => $size === null,
            ProductType::Fractional => $presentation === null,
        }) {
            throw ValidationException::withMessages(['lines' => 'Selecciona una variante disponible de '.$product->name.'.']);
        }

        $wholesale = $product->wholesale_enabled && ($special || $quantity >= $product->wholesale_min_quantity);
        $unitPrice = $presentation->price ?? ($wholesale ? $product->wholesale_price : $product->standard_price);
        $price = BigDecimal::of((string) $unitPrice)->toScale(2);
        $base = BigDecimal::of($presentation->base_quantity ?? '1')->multipliedBy($quantity)->toScale(4);
        if ($base->isGreaterThan('99999999999.9999')) {
            throw ValidationException::withMessages(['lines' => 'La cantidad supera el máximo admitido para '.$product->name.'.']);
        }

        return [
            'product_id' => $product->id, 'product_type' => $product->type->value, 'product_name' => $product->name,
            'category_name' => $category->name, 'product_size_id' => $size?->id, 'product_presentation_id' => $presentation?->id,
            'variant_label' => $presentation === null ? $size?->size : $presentation->base_quantity.' '.$product->unit,
            'unit' => $product->unit, 'quantity' => $quantity, 'presentation_quantity' => $presentation?->base_quantity,
            'base_quantity' => (string) $base, 'unit_price' => (string) $price, 'subtotal' => (string) $price->multipliedBy($quantity),
        ];
    }

    /** @param Item $item */
    public function move(Product $product, array $item, int $transaction, int $actor, string $time, ?string $reason = null): void
    {
        $quantity = BigDecimal::of($item['base_quantity']);
        $this->applyStockDelta($product, $item['product_size_id'], $reason === null ? $quantity->negated() : $quantity, 'lines');

        DB::table('inventory_movements')->insert([
            'transaction_id' => $transaction, 'user_id' => $actor,
            'type' => $reason === null ? MovementType::Exit->value : MovementType::Cancellation->value,
            'product_id' => $product->id, 'product_type' => $item['product_type'],
            'product_size_id' => $item['product_size_id'], 'product_presentation_id' => $item['product_presentation_id'],
            'variant_label' => $item['variant_label'], 'unit' => $item['unit'], 'quantity' => $item['quantity'],
            'presentation_quantity' => $item['presentation_quantity'], 'base_quantity' => $item['base_quantity'],
            'reason' => $reason, 'created_at' => $time,
        ]);
    }

    /** The caller holds the product lock and refreshes availability after posting the movements. */
    public function applyStockDelta(Product $product, ?int $sizeId, BigDecimal $delta, string $errorField): void
    {
        $size = $sizeId === null ? null : $product->sizes()->lockForUpdate()->findOrFail($sizeId);
        $after = BigDecimal::of($size->stock ?? $product->stock_base)->plus($delta);

        if ($after->isNegative()) {
            throw new CommercialConflict('INSUFFICIENT_STOCK', $errorField, 'El stock de '.$product->name.' ya no alcanza para esta operación.');
        }

        if ($after->isGreaterThan($size === null ? '99999999999.9999' : '2147483647')) {
            throw ValidationException::withMessages([$errorField => 'La devolución supera el stock máximo de '.$product->name.'.']);
        }

        if ($size === null) {
            $product->stock_base = (string) $after->toScale(4);
        } else {
            $size->forceFill(['stock' => $after->toInt(), 'lock_version' => DB::raw('lock_version + 1')])->save();
        }
    }

    public function refreshAvailability(Product $product): void
    {
        $product->lock_version++;
        $product->save();
        $this->threshold->handle($product);
    }
}
