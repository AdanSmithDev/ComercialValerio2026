<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPresentation;
use App\Models\ProductSize;
use App\Models\User;
use Database\Seeders\LocalSampleDataSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(LazilyRefreshDatabase::class);

test('RF-027 records fixed entries and rejects duplicate requests with an old version', function (): void {
    $employee = User::factory()->create();
    $product = Product::factory()->create()->refresh();
    $this->actingAs($employee)->get(route('inventory.entries.create', $product))->assertOk()->assertSeeText('Ingresar stock');
    $payload = ['quantity' => 3, 'lock_version' => $product->lock_version];
    $this->post(route('inventory.entries.store', $product), $payload)->assertRedirectToRoute('inventory.index');
    $this->post(route('inventory.entries.store', $product), $payload)->assertSessionHasErrors('lock_version');

    expect($product->refresh()->stock())->toBe('13.0000');
    $this->assertDatabaseCount('inventory_movements', 1);
    $this->assertDatabaseHas('inventory_movements', [
        'product_id' => $product->id, 'user_id' => $employee->id, 'type' => 'Entry', 'quantity' => 3,
    ]);
});

test('RF-027 validates clothing ownership and adds stock only to the selected size', function (): void {
    $size = ProductSize::factory()->create(['stock' => 5]);
    $other = ProductSize::factory()->create(['stock' => 3]);
    $product = Product::query()->findOrFail($size->product_id);
    $this->actingAs(User::factory()->create());
    $url = route('inventory.entries.store', $product);
    $payload = ['quantity' => 2, 'lock_version' => $product->lock_version];

    $this->post($url, $payload)->assertSessionHasErrors('variant_id');
    $this->post($url, $payload + ['variant_id' => $other->id])->assertSessionHasErrors('variant_id');
    $this->post($url, $payload + ['variant_id' => $size->id])->assertRedirectToRoute('inventory.index');

    expect($size->refresh()->stock)->toBe(7)->and((int) $size->lock_version)->toBe(1)
        ->and($other->refresh()->stock)->toBe(3)->and($product->refresh()->stock())->toBe('7');
    $this->assertDatabaseHas('inventory_movements', ['product_size_id' => $size->id, 'variant_label' => 'M', 'base_quantity' => '2']);
});

test('RF-027 multiplies fractional presentations exactly and records their snapshot', function (): void {
    $format = ProductPresentation::factory()->create(['base_quantity' => '0.3333']);
    $product = Product::query()->findOrFail($format->product_id);
    $this->actingAs(User::factory()->create())->post(route('inventory.entries.store', $product), [
        'quantity' => 3, 'variant_id' => $format->id, 'lock_version' => $product->lock_version,
    ])->assertRedirectToRoute('inventory.index');

    expect($product->refresh()->stock())->toBe('10.9999');
    $this->assertDatabaseHas('inventory_movements', [
        'product_presentation_id' => $format->id, 'presentation_quantity' => '0.3333', 'base_quantity' => '0.9999',
    ]);
});

test('RF-028 adjusts with a reason and rejects permission, invalid amount and negative stock', function (): void {
    $product = Product::factory()->create()->refresh();
    $route = route('admin.inventory.adjustments.store', $product);
    $payload = ['quantity' => 3, 'lock_version' => $product->lock_version];
    $this->actingAs(User::factory()->create())->post($route, $payload)->assertForbidden();

    $admin = User::factory()->create(['role' => 'Administrator']);
    $this->actingAs($admin)->get(route('admin.inventory.adjustments.create', $product))->assertOk()->assertSeeText('Motivo del ajuste');
    $this->post($route, $payload)->assertSessionHasErrors('reason');
    $this->post($route, array_replace($payload, ['quantity' => 0, 'reason' => 'Revisión física']))->assertSessionHasErrors('quantity');
    $this->post($route, array_replace($payload, ['quantity' => 11, 'reason' => 'Revisión física']))->assertSessionHasErrors('quantity');
    $this->post($route, $payload + ['reason' => 'Revisión física'])->assertRedirectToRoute('admin.inventory.movements.index');

    expect($product->refresh()->stock())->toBe('7.0000');
    $this->assertDatabaseCount('inventory_movements', 1);
    $this->assertDatabaseHas('inventory_movements', ['type' => 'Adjustment', 'reason' => 'Revisión física', 'user_id' => $admin->id]);
});

test('RF-029 combines movement type, category, product, date and responsible user', function (): void {
    $admin = User::factory()->create(['role' => 'Administrator', 'name' => 'Responsable A']);
    $employee = User::factory()->create();
    $category = Category::factory()->create();
    $target = Product::factory()->for($category)->create(['name' => 'Alimento objetivo'])->refresh();
    $other = Product::factory()->create(['name' => 'Alimento ajeno'])->refresh();

    $this->actingAs($employee)->get(route('admin.inventory.movements.index'))->assertForbidden();
    $this->post(route('inventory.entries.store', $other), ['quantity' => 1, 'lock_version' => $other->lock_version])->assertRedirect();
    $this->actingAs($admin)->post(route('admin.inventory.adjustments.store', $target), [
        'quantity' => 2, 'lock_version' => $target->lock_version, 'reason' => 'Control de prueba',
    ])->assertRedirect();
    $today = now()->toDateString();
    $this->get(route('admin.inventory.movements.index', [
        'type' => 'Adjustment', 'category' => $category->id, 'product' => $target->id,
        'from' => $today, 'to' => $today, 'employee' => $admin->id,
    ]))->assertOk()->assertSeeText('1–1 de 1 resultados')->assertSeeText('Control de prueba')->assertSeeText('Responsable A');
    $this->get(route('admin.inventory.movements.index', ['from' => '2026-12-06', 'to' => '2026-12-05']))
        ->assertSessionHasErrors('to');
});

test('RF-039 creates and closes threshold alerts after actual adjustment and replenishment', function (): void {
    $admin = User::factory()->create(['role' => 'Administrator']);
    $product = Product::factory()->create(['name' => 'Café molido', 'stock_threshold' => '8'])->refresh();
    $this->actingAs($admin)->post(route('admin.inventory.adjustments.store', $product), [
        'quantity' => 4, 'lock_version' => $product->lock_version, 'reason' => 'Merma',
    ])->assertRedirect();
    expect($product->refresh()->status->value)->toBe('InactiveThreshold');
    $this->assertDatabaseHas('stock_alerts', ['product_id' => $product->id, 'stock_base' => '6', 'processed_at' => null]);
    $this->get(route('admin.inventory.alerts.index', ['q' => 'CAFE', 'status' => 'pending']))
        ->assertOk()->assertSeeText('Café molido')->assertSeeText('Procesar alerta');

    $this->post(route('inventory.entries.store', $product), [
        'quantity' => 2, 'lock_version' => $product->lock_version,
    ])->assertRedirect();
    expect($product->refresh()->status->value)->toBe('Active');
    expect(DB::table('stock_alerts')->where('product_id', $product->id)->whereNotNull('processed_at')->exists())->toBeTrue();
    $this->get(route('admin.inventory.alerts.index', ['q' => 'cafe', 'status' => 'processed']))
        ->assertOk()->assertSeeText('Café molido')->assertSeeText('Automáticamente')->assertDontSeeText('Procesar alerta');
    $this->get(route('admin.inventory.alerts.index', ['q' => 'cafe', 'status' => 'pending']))
        ->assertOk()->assertDontSeeText('Café molido');
    $this->getJson(route('admin.inventory.alerts.index', ['status' => 'unknown']))
        ->assertUnprocessable()->assertJsonValidationErrors('status');
});

test('RF-039 audits a manual override and restores the threshold rule at zero', function (): void {
    $admin = User::factory()->create(['role' => 'Administrator', 'name' => 'Administradora de stock']);
    $product = Product::factory()->create(['stock_threshold' => '8'])->refresh();
    $this->actingAs($admin)->post(route('admin.inventory.adjustments.store', $product), [
        'quantity' => 4, 'lock_version' => $product->lock_version, 'reason' => 'Merma',
    ])->assertRedirect();
    $this->get(route('admin.inventory.alerts.edit', $product))->assertOk()->assertSeeText('Confirmar procesamiento');
    $url = route('admin.inventory.alerts.update', $product);
    $payload = ['lock_version' => $product->refresh()->lock_version];

    $this->actingAs(User::factory()->create())->patch($url, $payload)->assertForbidden();
    $this->actingAs($admin)->patch($url, $payload)->assertRedirectToRoute('admin.inventory.alerts.index');
    expect($product->refresh()->ignore_threshold_until_zero)->toBeTrue()->and($product->status->value)->toBe('Active');
    $this->assertDatabaseHas('stock_alerts', ['product_id' => $product->id, 'processed_by' => $admin->id]);
    $this->patch($url, $payload)->assertSessionHasErrors('alert');

    $adjust = route('admin.inventory.adjustments.store', $product);
    $this->post($adjust, ['quantity' => 1, 'lock_version' => $product->lock_version, 'reason' => 'Merma'])->assertRedirect();
    expect($product->refresh()->status->value)->toBe('Active');
    $this->post($adjust, ['quantity' => 5, 'lock_version' => $product->lock_version, 'reason' => 'Cierre de existencias'])->assertRedirect();
    expect($product->refresh()->ignore_threshold_until_zero)->toBeFalse()->and($product->status->value)->toBe('InactiveThreshold');
    $this->patch($url, ['lock_version' => $product->lock_version])->assertSessionHasErrors('alert');
    $this->assertDatabaseCount('stock_alerts', 2);
});

test('BR-051 replenishing a manually inactive product preserves its inactive state', function (): void {
    $product = Product::factory()->create(['status' => 'InactiveManual', 'stock_base' => 0])->refresh();
    $this->actingAs(User::factory()->create())->post(route('inventory.entries.store', $product), [
        'quantity' => 4, 'lock_version' => $product->lock_version,
    ])->assertRedirectToRoute('inventory.index');
    expect($product->refresh()->stock())->toBe('4.0000')->and($product->status->value)->toBe('InactiveManual');
});

test('RNF-004 local records feed the operational dashboard and seeding is repeatable', function (): void {
    $admin = User::factory()->create(['role' => 'Administrator']);
    $this->seed(LocalSampleDataSeeder::class);
    $movements = DB::table('inventory_movements')->count();
    $this->seed(LocalSampleDataSeeder::class);

    $this->assertDatabaseCount('categories', 3)->assertDatabaseCount('products', 8)
        ->assertDatabaseCount('customers', 4)->assertDatabaseCount('inventory_movements', $movements);
    expect($movements)->toBeGreaterThan(10);
    config(['ui.demo' => true]);
    $this->app->instance('env', 'local');
    $this->actingAs($admin)->get(route('dashboard', ['metis_demo' => 1]))->assertOk()
        ->assertSee('data-stock-chart', false)->assertDontSee('data-metis-demo', false)
        ->assertViewHas('activeProductCount', 6)->assertViewHas('pendingStockAlerts', 2);
    $this->get(route('inventory.index', ['q' => 'AZUCAR']))->assertOk()
        ->assertSeeText('[Prueba] Azúcar rubia de 1 kg')->assertDontSeeText('[Prueba] Quinua');
});
