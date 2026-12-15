<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductPresentation;
use App\Models\ProductSize;
use App\Models\User;
use Database\Seeders\GenericCustomerSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(LazilyRefreshDatabase::class);
beforeEach(fn () => Storage::fake('local'));

test('RF-030 RF-048 RF-032 RF-042 persists a mixed sale, applies wholesale per line and shows the history', function (): void {
    $this->seed(GenericCustomerSeeder::class);
    $employee = User::factory()->create(['role' => 'Employee']);
    $fixed = Product::factory()->create(['name' => 'Arroz peruano', 'wholesale_enabled' => true, 'wholesale_min_quantity' => 2, 'wholesale_price' => '4.25']);
    $size = ProductSize::factory()->create(['stock' => 5]);
    $bag = ProductPresentation::factory()->create();
    $lines = [saleLine($fixed->id, 2), saleLine($size->product_id, 1, $size->id), saleLine($bag->product_id, 3, $bag->id)];
    $payload = saleData($lines, '10.00');
    $payload['payments'][] = ['code' => 'Yape', 'amount' => '14.00'];

    $this->actingAs($employee)->postJson(route('sales.store'), $payload)->assertOk();
    $id = DB::table('transactions')->value('id');
    $this->assertDatabaseHas('transactions', ['id' => $id, 'status' => 'Completed', 'employee_id' => $employee->id, 'net_amount' => 24]);
    $this->assertDatabaseHas('transaction_items', ['transaction_id' => $id, 'product_id' => $fixed->id, 'unit_price' => 4.25]);
    $this->assertDatabaseHas('transaction_items', ['transaction_id' => $id, 'product_presentation_id' => $bag->id, 'base_quantity' => 1.5, 'presentation_quantity' => 0.5]);
    $this->assertDatabaseCount('transaction_payments', 2);
    $this->assertDatabaseHas('inventory_movements', ['transaction_id' => $id, 'type' => 'Exit', 'base_quantity' => 1.5]);
    expect($fixed->refresh()->stock_base)->toBe('8.0000')
        ->and($size->refresh()->stock)->toBe(4)
        ->and(Product::query()->findOrFail($bag->product_id)->stock_base)->toBe('8.5000');

    $this->get(route('sales.show', $id))->assertOk()->assertSeeText('Arroz peruano')->assertSeeText('Cliente Genérico')->assertSeeText('Yape');
    $this->get(route('sales.index', ['to' => now()->toDateString(), 'product' => 'arroz']))->assertOk()->assertSeeText('Venta #'.$id);
    $this->get(route('sales.index', ['category' => 'Otra categoría']))->assertOk()->assertDontSeeText('Venta #'.$id);

    $this->postJson(route('sales.store'), saleData([saleLine($fixed->id, 1)], '5.00'))->assertOk();
    $this->assertDatabaseHas('transaction_items', ['product_id' => $fixed->id, 'quantity' => 1, 'unit_price' => 5]);
});

test('RF-030 rejects invalid stock, totals and prices supplied by the browser without partial writes', function (): void {
    $this->seed(GenericCustomerSeeder::class);
    $product = Product::factory()->create();
    $other = Product::factory()->create(['stock_base' => '2']);
    $this->actingAs(User::factory()->create());
    $this->postJson(route('sales.store'), saleData([saleLine($product->id, 2), saleLine($other->id, 3)], '25.00'))
        ->assertUnprocessable()->assertJsonValidationErrors('lines');
    $this->postJson(route('sales.store'), saleData([saleLine($product->id, 2)], '9.99'))
        ->assertUnprocessable()->assertJsonValidationErrors('payments');
    $this->postJson(route('sales.store'), saleData([saleLine($product->id, 2) + ['unit_price' => '1.00']], '2.00'))
        ->assertUnprocessable()->assertJsonValidationErrors('lines.0');
    $this->assertDatabaseCount('transactions', 0)->assertDatabaseCount('inventory_movements', 0);
    expect($product->refresh()->stock_base)->toBe('10.0000');
});

test('RF-030 RF-033 treats retries as one sale and reverses the original quantities once', function (): void {
    $customer = Customer::factory()->create();
    $bag = ProductPresentation::factory()->create();
    $product = Product::query()->findOrFail($bag->product_id);
    $payload = saleData([saleLine($product->id, 18, $bag->id)], '63.00') + ['customer_id' => $customer->id];

    $this->actingAs(User::factory()->create())->postJson(route('sales.store'), $payload)->assertOk();
    $id = DB::table('transactions')->value('id');
    $this->postJson(route('sales.store'), $payload)->assertOk()->assertJsonPath('location', route('sales.show', $id));
    $payload['lines'][0]['quantity'] = 1;
    $this->postJson(route('sales.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('submission_id');
    $this->assertDatabaseCount('transactions', 1)->assertDatabaseCount('inventory_movements', 1)->assertDatabaseCount('stock_alerts', 1);
    expect($product->refresh()->stock_base)->toBe('1.0000');

    $bag->update(['base_quantity' => '0.4000']);
    $this->get(route('sales.cancel.confirm', $id))->assertOk()->assertSeeText('Motivo de cancelación');
    $this->patch(route('sales.cancel', $id), ['reason' => ''])->assertSessionHasErrors('reason');
    $this->patch(route('sales.cancel', $id), ['reason' => 'Cobro duplicado'])->assertRedirect(route('sales.show', $id));
    $this->patchJson(route('sales.cancel', $id), ['reason' => 'Reintento'])->assertUnprocessable();
    $this->assertDatabaseHas('transactions', ['id' => $id, 'status' => 'Cancelled', 'cancellation_reason' => 'Cobro duplicado']);
    $this->assertDatabaseHas('inventory_movements', ['transaction_id' => $id, 'type' => 'Cancellation', 'base_quantity' => 9]);
    $this->assertDatabaseCount('inventory_movements', 2);
    expect($product->refresh()->stock_base)->toBe('10.0000');
    $this->assertDatabaseMissing('stock_alerts', ['product_id' => $product->id, 'processed_at' => null]);

    $this->actingAs(User::factory()->create(['role' => 'Administrator']))
        ->get(route('customers.delete.confirm', $customer))->assertOk()->assertSeeText('ventas');
    $this->deleteJson(route('customers.destroy', $customer))->assertUnprocessable()->assertJsonValidationErrors('customer');
});

/** @return array{product_id: int, variant_id: ?int, quantity: int} */
function saleLine(int $productId, int $quantity, ?int $variantId = null): array
{
    return ['product_id' => $productId, 'variant_id' => $variantId, 'quantity' => $quantity];
}

/** @param list<array{product_id: int, variant_id: ?int, quantity: int}> $lines */
function saleData(array $lines, string $payment): array
{
    return [
        'submission_id' => (string) Str::uuid(),
        'lines' => $lines,
        'payments' => [['code' => 'Cash', 'amount' => $payment]],
    ];
}
