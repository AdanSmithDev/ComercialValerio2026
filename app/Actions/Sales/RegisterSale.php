<?php

namespace App\Actions\Sales;

use App\Actions\Commerce\CommercialConflict;
use App\Actions\Commerce\CommercialStock;
use App\Actions\Commerce\RecordPayment;
use App\Actions\Inventory\InventoryTimestamp;
use App\Jobs\GenerateCommercialDocument;
use App\Models\CommercialTransaction;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RegisterSale
{
    public function __construct(private readonly CommercialStock $stock, private readonly RecordPayment $payment) {}

    /**
     * RF-030, RF-048 / CU-30.
     *
     * @param  list<array{product_id: int, variant_id: ?int, quantity: int}>  $lines
     * @param  array<string, string>  $payments
     */
    public function handle(User $user, string $submission, ?int $customer, array $lines, array $payments): CommercialTransaction
    {
        ksort($payments);
        $payments = array_map(static fn (string $amount): string => (string) BigDecimal::of($amount)->toScale(2), $payments);
        $hash = hash('sha256', json_encode([$customer, $lines, $payments], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($user, $submission, $customer, $lines, $payments, $hash): CommercialTransaction {
            $actor = User::query()->lockForUpdate()->findOrFail($user->id);
            Gate::forUser($actor)->authorize('access-sales');

            $existing = CommercialTransaction::query()->where('employee_id', $actor->id)
                ->where('submission_id', $submission)->first();

            if ($existing !== null) {
                if ($existing->submission_hash !== $hash) {
                    throw new CommercialConflict('IDEMPOTENCY_CONFLICT', 'submission_id', 'Este borrador ya se registró. Abre una nueva venta antes de cobrar de nuevo.');
                }

                return $existing;
            }

            $buyers = Customer::query()->where('is_active', true);
            $buyer = ($customer === null ? $buyers->where('is_generic', true) : $buyers->whereKey($customer))
                ->sharedLock()->first();

            if ($buyer === null) {
                throw ValidationException::withMessages(['customer_id' => 'El cliente seleccionado ya no está disponible.']);
            }

            $person = $buyer->person()->firstOrFail();
            $products = Product::query()->whereKey(array_column($lines, 'product_id'))
                ->with('category')->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $items = [];
            $seen = [];
            $total = BigDecimal::zero();

            foreach ($lines as $index => $line) {
                $key = $line['product_id'].':'.$line['variant_id'];
                $product = $products->get($line['product_id']);

                if ($product === null || isset($seen[$key])) {
                    throw ValidationException::withMessages(['lines' => 'Selecciona productos vigentes y agrupa las cantidades por variante.']);
                }

                $seen[$key] = true;
                $item = $this->stock->snapshot($product, $line['variant_id'], $line['quantity']);
                $items[] = ['line_number' => $index + 1, ...$item];
                $total = $total->plus($item['subtotal']);
            }

            $paymentRows = $this->payment->rows($payments, $total);
            $time = InventoryTimestamp::format(now('UTC'));
            $sale = CommercialTransaction::query()->create([
                'type' => 'Sale', 'status' => 'Completed', 'customer_id' => $buyer->id, 'employee_id' => $actor->id,
                'customer_name' => trim($person->first_names.' '.$person->last_names), 'customer_document' => $person->dni,
                'occurred_at' => $time, 'finalized_at' => $time, 'gross_amount' => (string) $total, 'net_amount' => (string) $total,
                'submission_id' => $submission, 'submission_hash' => $hash,
            ]);
            $id = $sale->id;
            DB::table('sales')->insert(['transaction_id' => $id]);
            DB::table('transaction_documents')->insert(['transaction_id' => $id, 'created_at' => $time, 'updated_at' => $time]);
            DB::table('transaction_payments')->insert(array_map(
                static fn (array $payment): array => ['transaction_id' => $id, ...$payment],
                $paymentRows,
            ));
            DB::table('transaction_items')->insert(array_map(
                static fn (array $item): array => ['transaction_id' => $id, ...$item],
                $items,
            ));

            foreach ($items as $item) {
                $product = $products->get($item['product_id']) ?? throw new \LogicException('Producto de la salida no encontrado.');
                $this->stock->move($product, $item, $id, $actor->id, $time);
            }

            foreach ($products as $product) {
                $this->stock->refreshAvailability($product);
            }

            GenerateCommercialDocument::schedule($id);

            return $sale;
        }, 3);
    }
}
