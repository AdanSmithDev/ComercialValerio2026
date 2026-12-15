<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

test('RF-034 RF-035 RF-036 procesa reservas, versiones y pagos con los triggers de PostgreSQL', function (): void {
    Storage::fake('local');
    $product = Product::factory()->create(['for_order' => true, 'order_type' => 'Delivery', 'stock_base' => '6']);
    $buyer = Customer::factory()->create();
    $actor = User::factory()->create();
    $this->actingAs($actor);
    $token = (string) Str::uuid();
    $this->post(route('orders.store'), [
        'customer_id' => $buyer->id, 'submission_id' => $token,
        'lines' => [['product_id' => $product->id, 'quantity' => 3]],
    ])->assertRedirect();
    $order = DB::table('transactions')->where('submission_id', $token)->sole();
    expect($product->refresh()->stock_base)->toBe('3.0000');

    $this->put(route('orders.update', $order->id), [
        'lock_version' => 0, 'lines' => [['product_id' => $product->id, 'quantity' => 2]],
    ])->assertRedirectToRoute('orders.show', $order->id);
    expect($product->refresh()->stock_base)->toBe('4.0000');
    $this->assertDatabaseHas('purchase_orders', ['order_id' => $order->id, 'version' => 2]);
    $this->assertDatabaseCount('purchase_order_documents', 2);
    $this->patch(route('orders.deliver', $order->id), [
        'lock_version' => 1, 'payments' => [['code' => 'Cash', 'amount' => '10.00']],
    ])->assertRedirectToRoute('orders.show', $order->id);
    $this->assertDatabaseHas('orders', ['transaction_id' => $order->id, 'delivered_by' => $actor->id]);
    $this->assertDatabaseHas('transaction_documents', ['transaction_id' => $order->id, 'status' => 'Available']);
    expect($product->refresh()->stock_base)->toBe('4.0000');
    $this->get(route('orders.documents.show', [$order->id, 1]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('transactions.receipt', $order->id))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs(User::factory()->create(['role' => 'Administrator']))->get(route('admin.reports.monthly'))
        ->assertOk()->assertSeeText('S/ 10.00');
});
