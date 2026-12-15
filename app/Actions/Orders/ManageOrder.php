<?php

namespace App\Actions\Orders;

use App\Actions\Commerce\CommercialStock;
use App\Actions\Commerce\RecordPayment;
use App\Actions\Inventory\InventoryTimestamp;
use App\Domain\Catalog\ProductType;
use App\Jobs\GenerateCommercialDocument;
use App\Models\CommercialTransaction;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SystemParameter;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-import-type Item from CommercialStock
 *
 * @phpstan-type Selection array{product_id: int, variant_id: ?int, quantity: int}
 */
class ManageOrder
{
    public function __construct(
        private readonly CommercialStock $stock,
        private readonly RecordPurchaseOrder $purchaseOrder,
        private readonly RecordPayment $payment,
    ) {}

    /**
     * RF-034, RF-037, RF-048 / CU-34, CU-37.
     *
     * @param  list<Selection>  $lines
     */
    public function create(User $user, string $type, int $customer, string $submission, array $lines, bool $voucher, ?string $notes): CommercialTransaction
    {
        $hash = hash('sha256', json_encode([$type, $customer, $lines, $voucher, $notes], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($user, $type, $customer, $submission, $hash, $lines, $voucher, $notes): CommercialTransaction {
            $actor = $this->lockActor($user);
            $existing = CommercialTransaction::query()->where('employee_id', $actor->id)->where('submission_id', $submission)->first();
            if ($existing !== null) {
                if ($existing->submission_hash !== $hash || $existing->type !== 'Order') {
                    throw ValidationException::withMessages(['lines' => 'Este borrador ya fue enviado. Abre un pedido nuevo.']);
                }

                return $existing;
            }

            $buyer = Customer::query()->where('is_active', true)->where('is_generic', false)->sharedLock()->find($customer);
            if ($buyer === null) {
                throw ValidationException::withMessages(['customer_id' => 'Selecciona un cliente registrado y activo.']);
            }

            $person = $buyer->person()->firstOrFail();
            $address = $type === 'Delivery' ? $buyer->address : null;
            $time = InventoryTimestamp::format(now('UTC'));
            $products = $this->lockProducts(array_column($lines, 'product_id'));
            $items = $this->items($lines, $products, $type);
            $totals = $this->totals($items, $type, $voucher);
            $order = CommercialTransaction::query()->create([
                'type' => 'Order', 'status' => 'InProgress', 'customer_id' => $buyer->id, 'employee_id' => $actor->id,
                'customer_name' => trim($person->first_names.' '.$person->last_names), 'customer_document' => $person->dni,
                'occurred_at' => $time, 'notes' => $notes, 'submission_id' => $submission, 'submission_hash' => $hash,
                ...$totals,
            ]);

            DB::table('orders')->insert([
                'transaction_id' => $order->id, 'type' => $type,
                'delivery_address' => $address, 'uses_gas_voucher' => $voucher,
            ]);
            $this->replaceItems($order->id, $items);
            if ($type === 'Delivery') {
                $this->moveItems($items, $products, $order->id, $actor->id, $time);
                $this->updateAvailability($products);
            }

            $this->purchaseOrder->handle($order, $items, $type, $address, $voucher, $time);

            return $order;
        }, 3);
    }

    /**
     * RF-035 / CU-35.
     *
     * @param  list<Selection>  $lines
     */
    public function update(int $id, User $user, int $version, array $lines, bool $voucher, ?string $notes): void
    {
        DB::transaction(function () use ($id, $user, $version, $lines, $voucher, $notes): void {
            $actor = $this->lockActor($user);
            $order = $this->lockPendingOrder($id);
            if ($order->lock_version !== $version) {
                throw ValidationException::withMessages(['lines' => 'El pedido cambió. Vuelve a abrir el formulario antes de editarlo.']);
            }

            $details = $this->details($id);
            $this->validateVoucher($details->type, $voucher);
            $previous = $this->storedItems($id);
            $time = InventoryTimestamp::format(now('UTC'));
            $products = $this->lockProducts([...array_column($previous, 'product_id'), ...array_column($lines, 'product_id')]);
            if ($details->type === 'Delivery') {
                $this->moveItems($previous, $products, $id, $actor->id, $time, 'Reemplazo de la reserva al editar el pedido');
            }

            $items = $this->items($lines, $products, $details->type, $previous);
            $totals = $this->totals($items, $details->type, $voucher);
            $this->replaceItems($id, $items);
            $order->update(['notes' => $notes, 'lock_version' => $version + 1, ...$totals]);
            DB::table('orders')->where('transaction_id', $id)->update(['uses_gas_voucher' => $voucher]);

            if ($details->type === 'Delivery') {
                $this->moveItems($items, $products, $id, $actor->id, $time);
                $this->updateAvailability($products);
            }

            $this->purchaseOrder->handle($order, $items, $details->type, $details->delivery_address, $voucher, $time);
        }, 3);
    }

    /** RF-036 / CU-38.
     *
     * @param  array<string, string>  $payments
     */
    public function deliver(int $id, User $user, int $version, array $payments): void
    {
        DB::transaction(function () use ($id, $user, $version, $payments): void {
            $actor = $this->lockActor($user);
            $order = $this->lockPendingOrder($id);
            if ($order->lock_version !== $version) {
                throw ValidationException::withMessages(['payments' => 'El pedido cambió. Recarga su detalle antes de cobrarlo.']);
            }

            $time = InventoryTimestamp::format(now('UTC'));
            if ($this->details($id)->type === 'Special') {
                $items = $this->storedItems($id);
                $products = $this->lockProducts(array_column($items, 'product_id'));
                $this->moveItems($items, $products, $id, $actor->id, $time);
                $this->updateAvailability($products);
            }

            $this->payment->handle($id, $payments, BigDecimal::of($order->net_amount));
            DB::table('orders')->where('transaction_id', $id)->update(['delivered_by' => $actor->id]);
            $order->update(['status' => 'Delivered', 'finalized_at' => $time, 'lock_version' => $order->lock_version + 1]);
            DB::table('transaction_documents')->insert(['transaction_id' => $id, 'created_at' => $time, 'updated_at' => $time]);
            GenerateCommercialDocument::schedule($id);
        }, 3);
    }

    /** RF-038 / CU-36. */
    public function cancel(int $id, User $user, int $version, string $reason): void
    {
        DB::transaction(function () use ($id, $user, $version, $reason): void {
            $actor = $this->lockActor($user);
            $order = $this->lockPendingOrder($id);
            if ($order->lock_version !== $version) {
                throw ValidationException::withMessages(['reason' => 'El pedido cambió. Recarga su detalle antes de cancelarlo.']);
            }

            $time = InventoryTimestamp::format(now('UTC'));
            if ($this->details($id)->type === 'Delivery') {
                $items = $this->storedItems($id);
                $products = $this->lockProducts(array_column($items, 'product_id'));
                $this->moveItems($items, $products, $id, $actor->id, $time, $reason);
                $this->updateAvailability($products);
            }

            $order->update([
                'status' => 'Cancelled', 'cancelled_at' => $time, 'cancelled_by' => $actor->id,
                'cancellation_reason' => $reason, 'lock_version' => $order->lock_version + 1,
            ]);
        }, 3);
    }

    private function lockActor(User $user): User
    {
        $actor = User::query()->lockForUpdate()->findOrFail($user->id);
        Gate::forUser($actor)->authorize('access-sales');

        return $actor;
    }

    private function lockPendingOrder(int $id): CommercialTransaction
    {
        $order = CommercialTransaction::query()->where('type', 'Order')->lockForUpdate()->findOrFail($id);
        if ($order->status !== 'InProgress') {
            throw ValidationException::withMessages(['order' => 'Solo se pueden cambiar los pedidos en proceso.']);
        }

        return $order;
    }

    /** @return object{type: string, delivery_address: ?string} */
    private function details(int $id): object
    {
        /** @var object{type: string, delivery_address: ?string} $details */
        $details = DB::table('orders')->where('transaction_id', $id)->sole();

        return $details;
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Product>
     */
    private function lockProducts(array $ids): Collection
    {
        return Product::query()->whereKey($ids)->with('category')->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }

    /**
     * @param  list<Selection>  $lines
     * @param  Collection<int, Product>  $products
     * @param  list<Item>  $previous
     * @return list<Item>
     */
    private function items(array $lines, Collection $products, string $type, array $previous = []): array
    {
        $items = [];
        $seen = [];
        $special = $type === 'Special';
        $reserved = [];
        foreach ($previous as $item) {
            $reserved[$item['product_id'].':'.($item['product_size_id'] ?? $item['product_presentation_id'])] = $item['quantity'];
        }

        foreach ($lines as $index => $line) {
            $product = $products->get($line['product_id']);
            $key = $line['product_id'].':'.$line['variant_id'];
            if ($product === null || ! $product->for_order || $product->order_type !== $type || isset($seen[$key])
                || ($special && (! $product->wholesale_enabled || $product->type === ProductType::Fractional))) {
                throw ValidationException::withMessages(['lines' => 'Agrupa las cantidades por variante y usa productos habilitados para este tipo de pedido.']);
            }

            $seen[$key] = true;
            $hadReservation = isset($reserved[$key]) && (
                $line['quantity'] <= $reserved[$key] || ! BigDecimal::of($product->stock())->isLessThan($product->stock_threshold)
            );
            $items[] = [
                'line_number' => $index + 1,
                ...$this->stock->snapshot($product, $line['variant_id'], $line['quantity'], $special, $hadReservation),
            ];
        }

        return $items;
    }

    /** @return list<Item> */
    private function storedItems(int $id): array
    {
        /** @var list<Item> $items */
        $items = DB::table('transaction_items')->where('transaction_id', $id)->orderBy('line_number')
            ->get()->map(static fn (object $item): array => (array) $item)->values()->all();

        return $items;
    }

    /** @param list<Item> $items */
    private function replaceItems(int $id, array $items): void
    {
        DB::table('transaction_items')->where('transaction_id', $id)->delete();
        DB::table('transaction_items')->insert(array_map(
            static fn (array $item): array => ['transaction_id' => $id, ...$item],
            $items,
        ));
    }

    /**
     * @param  list<Item>  $items
     * @param  Collection<int, Product>  $products
     */
    private function moveItems(array $items, Collection $products, int $id, int $actor, string $time, ?string $reason = null): void
    {
        foreach ($items as $item) {
            $product = $products->get($item['product_id']) ?? throw new \LogicException('No existe el producto del movimiento.');
            $this->stock->move($product, $item, $id, $actor, $time, $reason);
        }
    }

    /** @param Collection<int, Product> $products */
    private function updateAvailability(Collection $products): void
    {
        foreach ($products as $product) {
            $this->stock->refreshAvailability($product);
        }
    }

    private function validateVoucher(string $type, bool $voucher): void
    {
        if ($type === 'Special' && $voucher) {
            throw ValidationException::withMessages(['uses_gas_voucher' => 'El vale de gas aplica a los pedidos a domicilio.']);
        }
    }

    /**
     * @param  list<Item>  $items
     * @return array{gross_amount: string, discount_amount: string, charge_amount: string, net_amount: string}
     */
    private function totals(array $items, string $type, bool $voucher): array
    {
        $this->validateVoucher($type, $voucher);
        $gross = array_reduce($items, static fn (BigDecimal $total, array $item): BigDecimal => $total->plus($item['subtotal']), BigDecimal::zero());
        if ($type === 'Special' && array_sum(array_column($items, 'quantity')) <= SystemParameter::positiveInteger('SPECIAL_ORDER_MIN_YARNS', 1)) {
            throw ValidationException::withMessages(['lines' => 'La cantidad de ovillos debe superar el mínimo configurado.']);
        }

        $charge = $type === 'Delivery' ? $this->parameterAmount('DELIVERY_FEE') : BigDecimal::zero();
        $discount = $voucher ? $this->parameterAmount('GAS_VOUCHER_DISCOUNT') : BigDecimal::zero();
        if ($discount->isGreaterThan($gross)) {
            throw ValidationException::withMessages(['uses_gas_voucher' => 'El vale de gas supera el subtotal del pedido.']);
        }

        $net = $gross->minus($discount)->plus($charge);
        if ($gross->isGreaterThan('999999999999.99') || $net->isGreaterThan('999999999999.99')) {
            throw ValidationException::withMessages(['lines' => 'El pedido supera el importe máximo admitido.']);
        }

        return [
            'gross_amount' => (string) $gross->toScale(2), 'discount_amount' => (string) $discount->toScale(2),
            'charge_amount' => (string) $charge->toScale(2), 'net_amount' => (string) $net->toScale(2),
        ];
    }

    private function parameterAmount(string $key): BigDecimal
    {
        $value = SystemParameter::query()->where('key', $key)->value('value');

        return BigDecimal::of(is_numeric($value) ? (string) $value : '0');
    }
}
