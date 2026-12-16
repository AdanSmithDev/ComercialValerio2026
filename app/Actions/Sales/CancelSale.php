<?php

namespace App\Actions\Sales;

use App\Actions\Commerce\CommercialStock;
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
    public function __construct(private readonly CommercialStock $stock) {}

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
                $this->stock->applyStockDelta($product, $exit->product_size_id, BigDecimal::of($exit->base_quantity), 'reason');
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
                $this->stock->refreshAvailability($product);
            }

            $sale->update([
                'status' => 'Cancelled', 'cancelled_at' => $time,
                'cancelled_by' => $actor->id, 'cancellation_reason' => $reason,
            ]);
        }, 3);
    }
}
