<?php

namespace App\Actions\Sales;

use App\Actions\Inventory\EvaluateStockThreshold;
use App\Actions\Inventory\InventoryTimestamp;
use App\Domain\Inventory\MovementType;
use App\Models\CommercialTransaction;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CancelSale
{
    public function __construct(private readonly EvaluateStockThreshold $threshold) {}

    /** RF-033 / CU-31: reverse the exact recorded exits, using their historical quantities. */
    public function handle(int $id, User $user, string $reason): void
    {
        DB::transaction(function () use ($id, $user, $reason): void {
            $actor = User::query()->sharedLock()->findOrFail($user->id);
            Gate::forUser($actor)->authorize('access-sales');
            $sale = CommercialTransaction::query()->where('type', 'Sale')->lockForUpdate()->findOrFail($id);

            if ($sale->status !== 'Completed') {
                throw ValidationException::withMessages(['reason' => 'Solo se puede cancelar una venta completada.']);
            }

            $exits = InventoryMovement::query()->where('transaction_id', $id)
                ->where('type', MovementType::Exit->value)->orderBy('id')->get();
            if ($exits->isEmpty()) {
                throw ValidationException::withMessages(['reason' => 'La venta no tiene salidas de inventario registradas para revertir.']);
            }

            $products = Product::query()->whereKey($exits->pluck('product_id')->all())->orderBy('id')
                ->lockForUpdate()->get()->keyBy('id');
            $time = InventoryTimestamp::format(now('UTC'));

            foreach ($exits as $exit) {
                $product = $products->get($exit->product_id) ?? throw new \LogicException('Producto de la salida no encontrado.');
                $this->restoreStock($product, $exit->product_size_id, BigDecimal::of($exit->base_quantity));
                $reversal = $exit->getAttributes();
                unset($reversal['id']);
                DB::table('inventory_movements')->insert(array_replace($reversal, [
                    'user_id' => $actor->id,
                    'type' => MovementType::Cancellation->value,
                    'reason' => $reason,
                    'created_at' => $time,
                ]));
            }

            foreach ($products as $product) {
                $product->lock_version++;
                $product->save();
                $this->threshold->handle($product);
            }

            $sale->update([
                'status' => 'Cancelled', 'cancelled_at' => $time,
                'cancelled_by' => $actor->id, 'cancellation_reason' => $reason,
            ]);
        }, 3);
    }

    private function restoreStock(Product $product, ?int $sizeId, BigDecimal $quantity): void
    {
        $size = $sizeId === null ? null : $product->sizes()->lockForUpdate()->findOrFail($sizeId);
        $stock = BigDecimal::of($size->stock ?? $product->stock_base)->plus($quantity);

        if ($stock->isGreaterThan($size === null ? '99999999999.9999' : '2147483647')) {
            throw ValidationException::withMessages(['reason' => 'La devolución supera el stock máximo de '.$product->name.'.']);
        }

        if ($size === null) {
            $product->stock_base = (string) $stock->toScale(4);
        } else {
            $size->forceFill(['stock' => $stock->toInt(), 'lock_version' => DB::raw('lock_version + 1')])->save();
        }
    }
}
