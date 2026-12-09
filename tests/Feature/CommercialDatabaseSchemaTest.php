<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('commercial migrations create the aggregates and seed the canonical payment methods', function (): void {
    foreach ([
        'transactions', 'sales', 'orders', 'transaction_items', 'payment_methods',
        'transaction_payments', 'purchase_orders', 'purchase_order_items',
        'transaction_documents', 'purchase_order_documents', 'reports',
    ] as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }

    expect(DB::table('payment_methods')->orderBy('code')->pluck('name', 'code')->all())
        ->toBe([
            'Card' => 'Tarjeta',
            'Cash' => 'Efectivo',
            'Transfer' => 'Transferencia',
            'Yape' => 'Yape',
        ]);
});

test('RF-030 and RF-034 only allow the matching transaction subtype', function (): void {
    $transactionId = insertCommercialTransaction([
        'type' => 'Sale',
        'status' => 'Completed',
        'finalized_at' => '2026-12-05 10:00:00',
    ]);
    DB::table('sales')->insert(['transaction_id' => $transactionId]);

    expect(fn () => DB::table('orders')->insert([
        'transaction_id' => $transactionId,
        'type' => 'Delivery',
        'delivery_address' => 'Av. Principal 123',
    ]))->toThrow(QueryException::class);
});

test('RF-030 requires a positive payment and one row per method', function (): void {
    $transactionId = insertCommercialTransaction([
        'type' => 'Sale',
        'status' => 'Completed',
        'finalized_at' => '2026-12-05 10:00:00',
    ]);
    $payment = [
        'transaction_id' => $transactionId,
        'payment_method_id' => DB::table('payment_methods')->where('code', 'Cash')->value('id'),
    ];

    expect(fn () => DB::table('transaction_payments')->insert($payment + ['amount' => '0.00']))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('transaction_payments')->insert($payment + ['amount' => '0.001']))
        ->toThrow(QueryException::class);

    DB::table('transaction_payments')->insert($payment + ['amount' => '10.00']);

    expect(fn () => DB::table('transaction_payments')->insert($payment + ['amount' => '5.00']))
        ->toThrow(QueryException::class);
});

test('DP-009 prevents attaching a product presentation to another product', function (): void {
    $product = Product::factory()->create(['type' => 'Fractional', 'standard_price' => null]);
    $otherProduct = Product::factory()->create(['type' => 'Fractional', 'standard_price' => null]);
    $presentationId = DB::table('product_presentations')->insertGetId([
        'product_id' => $product->id,
        'base_quantity' => '0.5000',
        'price' => '5.00',
    ]);
    $line = [
        'transaction_id' => insertCommercialTransaction([
            'type' => 'Sale',
            'status' => 'Completed',
            'finalized_at' => '2026-12-05 10:00:00',
        ]),
        'line_number' => 1,
        'product_presentation_id' => $presentationId,
        'product_name' => $product->name,
        'product_type' => 'Fractional',
        'category_name' => $product->category->name,
        'variant_label' => '0.5 kg',
        'unit' => 'kg',
        'quantity' => 2,
        'presentation_quantity' => '0.5000',
        'base_quantity' => '1.0000',
        'unit_price' => '5.00',
        'subtotal' => '10.00',
    ];

    expect(fn () => DB::table('transaction_items')->insert($line + ['product_id' => $otherProduct->id]))
        ->toThrow(QueryException::class);

    DB::table('transaction_items')->insert($line + ['product_id' => $product->id]);

    expect(DB::table('transaction_items')->where('transaction_id', $line['transaction_id'])->count())->toBe(1);
});

test('DP-015 preserves independent purchase order revisions and their documents', function (): void {
    $customer = Customer::factory()->create();
    $orderId = insertCommercialTransaction(['type' => 'Order', 'status' => 'InProgress'], $customer);
    DB::table('orders')->insert([
        'transaction_id' => $orderId,
        'type' => 'Delivery',
        'delivery_address' => 'Av. Principal 123',
    ]);
    $order = [
        'order_id' => $orderId,
        'customer_id' => $customer->id,
        'customer_name' => 'Cliente de prueba',
        'customer_document' => '12345678',
        'order_type' => 'Delivery',
        'delivery_address' => 'Av. Principal 123',
        'gross_amount' => '10.00',
        'net_amount' => '10.00',
        'generated_at' => now(),
    ];
    $first = DB::table('purchase_orders')->insertGetId($order + ['version' => 1]);
    $second = DB::table('purchase_orders')->insertGetId($order + ['version' => 2]);

    expect(fn () => DB::table('purchase_orders')->insert($order + ['version' => 2]))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('purchase_orders')->where('id', $first)->update(['version' => 3]))
        ->toThrow(QueryException::class);

    foreach ([$first, $second] as $id) {
        DB::table('purchase_order_documents')->insert([
            'purchase_order_id' => $id,
            'status' => 'Available',
            'disk' => 'local',
            'path' => "orders/{$id}.pdf",
            'sha256' => str_repeat('a', 64),
            'bytes' => 2048,
            'generated_at' => now(),
        ]);
    }

    expect(fn () => DB::table('purchase_orders')->where('id', $first)->delete())
        ->toThrow(QueryException::class);
    expect(DB::table('purchase_order_documents')->count())->toBe(2);
});

test('RF-046 only exposes a completed report with its file metadata', function (): void {
    $report = [
        'type' => 'Daily',
        'user_id' => User::factory()->create()->id,
        'starts_on' => '2026-12-05',
        'ends_on' => '2026-12-05',
        'filters' => '{}',
    ];

    expect(fn () => DB::table('reports')->insert($report + ['status' => 'Available']))
        ->toThrow(QueryException::class);

    DB::table('reports')->insert($report);

    expect(DB::table('reports')->value('status'))->toBe('Pending');
});

/** @param array<string, mixed> $fields */
function insertCommercialTransaction(array $fields, ?Customer $customer = null): int
{
    return DB::table('transactions')->insertGetId($fields + [
        'customer_id' => ($customer ?? Customer::factory()->create())->id,
        'employee_id' => User::factory()->create()->id,
        'customer_name' => 'Cliente de prueba',
        'customer_document' => '12345678',
        'occurred_at' => '2026-12-05 10:00:00',
        'gross_amount' => '10.00',
        'net_amount' => '10.00',
    ]);
}
