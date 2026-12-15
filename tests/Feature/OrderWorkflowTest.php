<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\SystemParameter;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(LazilyRefreshDatabase::class);

test('RF-034 RF-035 RF-038 RF-041 RF-048 reserves and replaces a delivery, preserves both PDFs and restores only its current reserve', function (): void {
    Storage::fake('local');
    $buyer = Customer::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Agua de reparto', 'for_order' => true, 'order_type' => 'Delivery', 'stock_base' => '6.0000',
        'wholesale_enabled' => true, 'wholesale_min_quantity' => 3, 'wholesale_price' => '4.00',
    ]);
    SystemParameter::query()->where('key', 'DELIVERY_FEE')->update(['value' => '3.00']);
    SystemParameter::query()->where('key', 'GAS_VOUCHER_DISCOUNT')->update(['value' => '2.00']);
    $this->actingAs(User::factory()->create());

    $payload = [
        'customer_id' => $buyer->id, 'submission_id' => (string) Str::uuid(), 'uses_gas_voucher' => true,
        'lines' => [['product_id' => $product->id, 'quantity' => 5]], 'notes' => 'Antes del mediodía',
    ];
    $this->post(route('orders.store'), $payload)->assertRedirect();
    $id = DB::table('transactions')->value('id');
    $this->post(route('orders.store'), $payload)->assertRedirectToRoute('orders.show', $id);
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseHas('transactions', ['id' => $id, 'net_amount' => 21, 'status' => 'InProgress']);
    $this->assertDatabaseHas('transaction_items', ['transaction_id' => $id, 'unit_price' => 4]);
    expect($product->refresh()->stock_base)->toBe('1.0000');

    $original = $this->get(route('orders.documents.show', [$id, 1]))->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
    expect($original)->toStartWith('%PDF-1.4')->toContain('Total S/ 21');
    $this->get(route('transactions.receipt', $id))->assertNotFound();
    $this->get(route('orders.edit', $id))->assertOk()->assertSeeText('Guardar cambios');

    $this->put(route('orders.update', $id), [
        'lock_version' => 0, 'lines' => [['product_id' => $product->id, 'quantity' => 7]],
    ])->assertSessionHasErrors('lines');
    expect($product->refresh()->stock_base)->toBe('1.0000');
    $this->assertDatabaseCount('purchase_orders', 1);

    $this->put(route('orders.update', $id), [
        'lock_version' => 0, 'lines' => [['product_id' => $product->id, 'quantity' => 2]],
    ])->assertRedirectToRoute('orders.show', $id);
    expect($product->refresh()->stock_base)->toBe('4.0000');
    $this->assertDatabaseHas('purchase_orders', ['order_id' => $id, 'version' => 2, 'net_amount' => 13]);
    $this->assertDatabaseHas('transaction_items', ['transaction_id' => $id, 'unit_price' => 5]);
    expect($this->get(route('orders.documents.show', [$id, 1]))->assertOk()->getContent())->toBe($original);
    expect($this->get(route('orders.documents.show', [$id, 2]))->assertOk()->getContent())->toContain('Total S/ 13');

    $this->patchJson(route('orders.cancel', $id), ['lock_version' => 0, 'reason' => 'Versión vieja'])->assertUnprocessable();
    $this->patch(route('orders.cancel', $id), ['lock_version' => 1, 'reason' => 'El cliente canceló'])
        ->assertRedirectToRoute('orders.show', $id);
    $this->patchJson(route('orders.cancel', $id), ['lock_version' => 2, 'reason' => 'Otra vez'])->assertUnprocessable();
    expect($product->refresh()->stock_base)->toBe('6.0000');
    $this->get(route('orders.index', ['status' => 'Cancelled', 'product' => 'Agua']))->assertOk()->assertSeeText('Pedido #'.$id);
    $this->get(route('customers.history', $buyer))->assertOk()->assertSeeText('Pedido #'.$id)->assertSeeText('Cancelado');
});

test('RF-036 RF-037 registra ovillos sin reservar, exige stock al entregar y emite el comprobante con pagos exactos', function (): void {
    Storage::fake('local');
    $buyer = Customer::factory()->create();
    $product = Product::factory()->create([
        'for_order' => true, 'order_type' => 'Special', 'stock_base' => '1.0000',
        'wholesale_enabled' => true, 'wholesale_min_quantity' => 100, 'wholesale_price' => '4.00',
    ]);
    $actor = User::factory()->create();
    $this->actingAs($actor);

    $payload = [
        'customer_id' => $buyer->id, 'submission_id' => (string) Str::uuid(),
        'lines' => [['product_id' => $product->id, 'quantity' => 1]],
    ];
    $this->post(route('orders.special.store'), $payload)->assertSessionHasErrors('lines');
    $payload['lines'][0]['quantity'] = 2;
    $this->post(route('orders.special.store'), $payload)->assertRedirect();
    $id = DB::table('transactions')->value('id');
    $this->assertDatabaseHas('transactions', ['id' => $id, 'net_amount' => 8, 'status' => 'InProgress']);
    $this->assertDatabaseCount('inventory_movements', 0);

    $payments = ['lock_version' => 0, 'payments' => [['code' => 'Cash', 'amount' => '3.00'], ['code' => 'Yape', 'amount' => '5.00']]];
    $this->patchJson(route('orders.deliver', $id), $payments)->assertUnprocessable()->assertJsonValidationErrors('lines');
    $product->update(['stock_base' => '3.0000']);
    $this->patch(route('orders.deliver', $id), $payments)->assertRedirectToRoute('orders.show', $id);
    $this->assertDatabaseHas('orders', ['transaction_id' => $id, 'delivered_by' => $actor->id]);
    $this->assertDatabaseHas('transactions', ['id' => $id, 'status' => 'Delivered']);
    $this->assertDatabaseHas('inventory_movements', ['transaction_id' => $id, 'type' => 'Exit', 'quantity' => 2]);
    $this->assertDatabaseCount('transaction_payments', 2);
    expect($this->get(route('transactions.receipt', $id))->assertOk()->getContent())->toContain('Yape')->toContain('S/ 5');
    $this->patchJson(route('orders.deliver', $id), $payments)->assertUnprocessable()->assertJsonValidationErrors('order');
    expect($product->refresh()->stock_base)->toBe('1.0000');
});

test('RF-043 RF-046 RF-047 reporta solo transacciones finalizadas y administra la exportación privada', function (): void {
    Storage::fake('local');
    $buyer = Customer::factory()->create();
    $product = Product::factory()->create(['name' => 'Botella en reportes', 'for_order' => true, 'order_type' => 'Delivery']);
    $employee = User::factory()->create();
    $this->actingAs($employee);

    $payload = [
        'customer_id' => $buyer->id, 'submission_id' => (string) Str::uuid(),
        'lines' => [['product_id' => $product->id, 'quantity' => 2]],
    ];
    $this->post(route('orders.store'), $payload)->assertRedirect();
    $id = DB::table('transactions')->value('id');
    $this->patch(route('orders.deliver', $id), ['lock_version' => 0, 'payments' => [['code' => 'Cash', 'amount' => '10.00']]])->assertRedirect();
    $payload['submission_id'] = (string) Str::uuid();
    $payload['lines'][0]['quantity'] = 4;
    $this->post(route('orders.store'), $payload)->assertRedirect();

    $this->get(route('admin.reports.daily'))->assertForbidden();
    $this->post(route('admin.reports.export', 'daily'))->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'Administrator']));
    $this->get(route('admin.reports.daily'))->assertOk()->assertSeeText('Efectivo')->assertSeeText('S/ 10.00')->assertDontSeeText('S/ 30.00');
    $this->get(route('admin.reports.rotation', ['top' => 1]))->assertOk()->assertSeeText('Botella en reportes')->assertSeeText('S/ 10.00');
    $this->get(route('admin.reports.monthly'))->assertOk()->assertSeeText('Operaciones por día')->assertSee('data-activity-chart', false);
    $pdf = $this->post(route('admin.reports.export', 'monthly'))->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
    expect($pdf)->toStartWith('%PDF-1.4')->toContain('Efectivo');
    $this->assertDatabaseHas('reports', ['type' => 'Monthly', 'status' => 'Available']);
    $this->get(route('dashboard', ['days' => 30]))->assertOk()->assertSeeText('Actividad comercial')->assertSee('data-stock-chart', false)->assertSee('data-activity-chart', false);
});
