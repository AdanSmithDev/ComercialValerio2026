<?php

namespace App\Actions\Inventory;

use App\Domain\Catalog\ProductType;
use App\Domain\Inventory\MovementType;
use App\Models\Product;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordStockMovement
{
    public function __construct(private readonly EvaluateStockThreshold $threshold) {}

    /** RF-027, RF-028 / CU-27, CU-28. */
    public function handle(Product $product, User $actor, int $version, int $quantity, ?int $variantId, bool $adjustment, ?string $reason): void
    {
        DB::transaction(function () use ($product, $actor, $version, $quantity, $variantId, $adjustment, $reason): void {
            $current = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();

            if ($current->lock_version !== $version) {
                throw ValidationException::withMessages(['lock_version' => 'El stock cambió. Vuelve a abrir el formulario para revisar las existencias.']);
            }

            $size = $current->type === ProductType::Clothing ? $current->sizes()->whereKey($variantId)->lockForUpdate()->first() : null;
            $presentation = $current->type === ProductType::Fractional ? $current->presentations()->whereKey($variantId)->first() : null;

            if (match ($current->type) {
                ProductType::Fixed => $variantId !== null,
                ProductType::Clothing => $size === null,
                ProductType::Fractional => $presentation === null,
            }) {
                throw ValidationException::withMessages(['variant_id' => 'Selecciona una variante de este producto.']);
            }

            $delta = BigDecimal::of($presentation->base_quantity ?? '1')->multipliedBy($quantity);
            $before = BigDecimal::of($size->stock ?? $current->stock_base);
            $after = $adjustment ? $before->minus($delta) : $before->plus($delta);

            if ($after->isNegative() || $after->isGreaterThan($size === null ? '99999999999.9999' : '2147483647')) {
                throw ValidationException::withMessages(['quantity' => $adjustment ? 'La cantidad supera el stock disponible.' : 'El ingreso supera el máximo de existencias.']);
            }

            if ($size === null) {
                $current->stock_base = (string) $after->toScale(4);
            } else {
                $size->forceFill(['stock' => $after->toInt(), 'lock_version' => DB::raw('lock_version + 1')])->save();
            }

            $current->lock_version++;
            $current->save();

            DB::table('inventory_movements')->insert([
                'product_id' => $current->getKey(),
                'product_type' => $current->type->value,
                'product_size_id' => $size?->getKey(),
                'product_presentation_id' => $presentation?->getKey(),
                'presentation_quantity' => $presentation?->base_quantity,
                'variant_label' => $presentation === null ? $size?->size : $presentation->base_quantity.' '.$current->unit,
                'user_id' => $actor->getKey(),
                'type' => $adjustment ? MovementType::Adjustment->value : MovementType::Entry->value,
                'quantity' => $quantity,
                'base_quantity' => (string) $delta->toScale(4),
                'unit' => $current->unit,
                'reason' => $reason,
            ]);

            $this->threshold->handle($current);
        }, 3);
    }
}
