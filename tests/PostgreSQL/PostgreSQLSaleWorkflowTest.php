<?php

use App\Actions\Inventory\RecordStockMovement;
use App\Actions\Sales\RegisterSale;
use App\Domain\Documents\ReceiptDeliveryStatus;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ReceiptWhatsAppDelivery;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

beforeEach(fn () => Storage::fake('local'));

test('RNF-006 y RF-031 registran una sola venta y procesan su comprobante desde la cola PostgreSQL', function (): void {
    config(['services.whatsapp.provider' => 'simulated', 'services.whatsapp.allow_real_sends' => false]);
    $actor = User::factory()->create();
    $buyer = Customer::factory()->create();
    $product = Product::factory()->create(['stock_base' => '10', 'standard_price' => '5.00']);
    $key = Str::uuid()->toString();
    $token = $actor->createToken('Contrato PostgreSQL', ['sales:write'])->plainTextToken;
    $payload = [
        'customer_id' => $buyer->id,
        'lines' => [['product_id' => $product->id, 'quantity' => 1]],
        'payments' => [['code' => 'Cash', 'amount' => '5.00']],
    ];

    $this->withToken($token)->withHeader('Idempotency-Key', $key);
    $sale = $this->postJson('/api/v1/sales', $payload)->assertCreated()->json('data');
    $this->postJson('/api/v1/sales', $payload)->assertOk()->assertExactJson(['data' => $sale]);
    expect($product->refresh()->stock_base)->toBe('9.0000');
    $this->assertDatabaseHas('inventory_movements', ['transaction_id' => $sale['id'], 'type' => 'Exit', 'quantity' => 1]);

    $this->actingAs($actor, 'web')->post(route('transactions.whatsapp.store', $sale['id']), [
        'phone' => '999555888', 'consent' => '1',
    ])->assertRedirect();
    $delivery = ReceiptWhatsAppDelivery::query()->where('transaction_id', $sale['id'])->sole();
    expect($delivery->status)->toBe(ReceiptDeliveryStatus::Queued);
    $job = Queue::connection('database')->pop('whatsapp');
    expect($job)->not->toBeNull();
    $job->fire();
    expect($delivery->refresh()->status)->toBe(ReceiptDeliveryStatus::Accepted);
});

test('RF-030 RF-033 RF-039 commits a sale and its reversal through Laravel with all PostgreSQL constraints active', function (): void {
    $customer = Customer::factory()->create();
    $actor = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Café de los Andes', 'stock_base' => '2']);
    $time = now('UTC')->setMicrosecond(750_000);
    $this->travelTo($time);
    $payload = [
        'submission_id' => (string) Str::uuid(), 'customer_id' => $customer->id,
        'lines' => [['product_id' => $product->id, 'quantity' => 1]],
        'payments' => [['code' => 'Cash', 'amount' => '2.00'], ['code' => 'Yape', 'amount' => '3.00']],
    ];
    $this->actingAs($actor)->postJson(route('sales.store'), $payload)->assertOk();
    $sale = DB::table('transactions')->where('submission_id', $payload['submission_id'])->sole();
    $this->postJson(route('sales.store'), $payload)->assertOk()->assertJsonPath('location', route('sales.show', $sale->id));
    $this->assertDatabaseHas('inventory_movements', ['transaction_id' => $sale->id, 'type' => 'Exit', 'base_quantity' => 1]);
    $this->assertDatabaseHas('stock_alerts', ['product_id' => $product->id, 'created_at' => $time->toDateTimeString(), 'processed_at' => null]);

    $this->actingAs(User::factory()->create(['role' => 'Administrator']))
        ->deleteJson(route('customers.destroy', $customer))->assertUnprocessable()->assertJsonValidationErrors('customer');
    $this->get(route('admin.inventory.alerts.index', ['q' => 'CAFE', 'status' => 'pending']))
        ->assertOk()->assertSeeText('Café de los Andes');
    $this->patch(route('sales.cancel', $sale->id), ['reason' => 'Reversión de prueba'])->assertRedirectToRoute('sales.show', $sale->id);
    $this->assertDatabaseHas('stock_alerts', ['product_id' => $product->id, 'processed_at' => $time->toDateTimeString()]);
    $this->get(route('admin.inventory.alerts.index', ['q' => 'CAFE', 'status' => 'processed']))
        ->assertOk()->assertSeeText('Café de los Andes');
    $this->assertDatabaseHas('transactions', ['id' => $sale->id, 'status' => 'Cancelled']);
    $this->assertDatabaseHas('inventory_movements', ['transaction_id' => $sale->id, 'type' => 'Cancellation', 'base_quantity' => 1]);
    expect($product->refresh()->stock_base)->toBe('2.0000');
});

test('RF-030 serializes competing sales and protects stock against stale adjustments', function (): void {
    $product = Product::factory()->create(['stock_base' => '1', 'stock_threshold' => '0'])->refresh();
    $actors = User::factory()->count(2)->create();
    $buyer = Customer::factory()->create();
    $lines = [['product_id' => $product->id, 'quantity' => 1, 'variant_id' => null]];
    $payments = ['Cash' => '5.00'];
    $registerSale = app(RegisterSale::class);
    $holder = DB::connection();
    $contender = DB::connectUsing('pgsql_sale_contender', $holder->getConfig());
    $secondId = (string) Str::uuid();
    $version = $product->lock_version;

    $holder->beginTransaction();
    try {
        $winner = $registerSale->handle($actors[0], (string) Str::uuid(), $buyer->id, $lines, $payments);
        $contender->statement("SET lock_timeout TO '250ms'");
        DB::setDefaultConnection('pgsql_sale_contender');
        expect(fn () => $registerSale->handle($actors[1], $secondId, $buyer->id, $lines, $payments))
            ->toThrow(QueryException::class, '55P03');
        DB::setDefaultConnection('pgsql');
        $holder->commit();
    } finally {
        DB::setDefaultConnection('pgsql');
        if ($holder->transactionLevel() > 0) {
            $holder->rollBack();
        }
        DB::purge('pgsql_sale_contender');
    }

    expect(fn () => $registerSale->handle($actors[1], $secondId, $buyer->id, $lines, $payments))
        ->toThrow(ValidationException::class, 'ya no alcanza');
    expect(fn () => app(RecordStockMovement::class)->handle($product, $actors[1], $version, 1, null, true, 'Ajuste concurrente'))
        ->toThrow(ValidationException::class, 'El stock cambió');
    $this->assertDatabaseMissing('transactions', ['submission_id' => $secondId]);
    $this->assertDatabaseHas('inventory_movements', ['transaction_id' => $winner->id, 'type' => 'Exit', 'quantity' => 1]);
    expect($product->refresh()->stock_base)->toBe('0.0000');
});
