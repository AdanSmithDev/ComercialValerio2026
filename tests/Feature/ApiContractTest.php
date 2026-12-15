<?php

use App\Models\Product;
use App\Models\ProductPresentation;
use App\Models\User;
use Database\Seeders\GenericCustomerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Symfony\Component\Yaml\Yaml;

uses(RefreshDatabase::class);

test('RNF-006 mantiene el inventario de operaciones del contrato OpenAPI', function (): void {
    $contract = Yaml::parseFile(base_path('docs/03-design/api/openapi.yaml'));

    expect($contract['servers'][0]['url'])->toBe('/api/v1')
        ->and(array_keys($contract['paths']))->toBe(['/products', '/products/{productId}', '/sales'])
        ->and(route('api.v1.products.index', absolute: false))->toBe('/api/v1/products')
        ->and(route('api.v1.products.show', ['productId' => 1], false))->toBe('/api/v1/products/1')
        ->and(route('api.v1.sales.store', absolute: false))->toBe('/api/v1/sales');
});

test('RNF-006 exige token real y distingue capacidades y cuentas inactivas', function (): void {
    $employee = User::factory()->create();
    $this->getJson('/api/v1/products')->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer')
        ->assertExactJson(['message' => 'Autenticación requerida.', 'code' => 'UNAUTHENTICATED', 'errors' => []]);
    $this->actingAs($employee, 'web')->getJson('/api/v1/products')->assertUnauthorized();

    $token = $employee->createToken('Lectura', ['products:read']);
    $this->withToken($token->plainTextToken)->postJson('/api/v1/sales')->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
    $employee->update(['is_active' => false]);
    auth()->forgetGuards();
    $this->getJson('/api/v1/products')->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');

    $token->accessToken->delete();
    auth()->forgetGuards();
    $this->getJson('/api/v1/products')->assertUnauthorized();
});

test('RNF-006 lista el catálogo paginado y muestra únicamente las variantes activas', function (): void {
    $product = Product::factory()->create(['name' => 'Quinúa', 'type' => 'Fractional', 'standard_price' => null, 'stock_base' => '10.0000']);
    $presentation = ProductPresentation::factory()->create(['product_id' => $product->id, 'is_active' => true, 'base_quantity' => '0.2500', 'price' => '4.25']);
    ProductPresentation::factory()->create(['product_id' => $product->id, 'is_active' => false, 'base_quantity' => '0.5000']);
    $inactive = Product::factory()->create(['status' => 'InactiveManual']);
    $token = User::factory()->create()->createToken('Lectura', ['products:read'])->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/products?q=quinua&per_page=1')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $product->id)
        ->assertJsonPath('data.0.stock', '10.0000')->assertJsonPath('meta.per_page', 1)
        ->assertJsonStructure(['data', 'links' => ['first', 'last', 'prev', 'next'], 'meta' => ['current_page', 'last_page', 'per_page', 'total', 'from', 'to']]);
    $this->getJson('/api/v1/products/'.$product->id)->assertOk()
        ->assertJsonPath('data.presentations.0', ['id' => $presentation->id, 'base_quantity' => '0.2500', 'price' => '4.25'])
        ->assertJsonCount(1, 'data.presentations')->assertJsonCount(0, 'data.sizes')
        ->assertJsonMissingPath('data.reference_image_path');
    $this->getJson('/api/v1/products/'.$inactive->id)->assertNotFound()->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
    $this->getJson('/api/v1/products?unknown=1')->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_FAILED')
        ->assertJsonValidationErrors('unknown', 'errors');
});

test('RNF-006 registra una venta una vez y devuelve la misma respuesta en la repetición', function (): void {
    $this->seed(GenericCustomerSeeder::class);
    $product = Product::factory()->create(['standard_price' => '3.50', 'stock_base' => '10.0000']);
    $token = User::factory()->create()->createToken('Venta', ['sales:write'])->plainTextToken;
    $key = Str::uuid()->toString();
    $payload = [
        'lines' => [['product_id' => $product->id, 'quantity' => 2]],
        'payments' => [['code' => 'Cash', 'amount' => '7.00']],
    ];

    $this->withToken($token)->withHeader('Idempotency-Key', $key);
    $sale = $this->postJson('/api/v1/sales', $payload)->assertCreated()
        ->assertJsonPath('data.total', '7.00')->assertJsonPath('data.currency', 'PEN')->json('data');
    expect($sale['registered_at'])->toMatch('/Z$/');
    $this->postJson('/api/v1/sales', $payload)->assertOk()->assertExactJson(['data' => $sale]);
    $this->postJson('/api/v1/sales', array_replace($payload, ['payments' => [['code' => 'Cash', 'amount' => '8.00']]]))
        ->assertConflict()->assertJsonPath('code', 'IDEMPOTENCY_CONFLICT');
    $this->assertDatabaseCount('transactions', 1);
    $this->assertDatabaseCount('inventory_movements', 1);
    expect($product->refresh()->stock())->toBe('8.0000');
});

test('RNF-006 valida formato e idempotencia y revierte ventas sin stock', function (): void {
    $this->seed(GenericCustomerSeeder::class);
    $product = Product::factory()->create(['standard_price' => '3.50', 'stock_base' => '1.0000']);
    $token = User::factory()->create()->createToken('Venta', ['sales:write'])->plainTextToken;
    $payload = [
        'lines' => [['product_id' => $product->id, 'quantity' => 2]],
        'payments' => [['code' => 'Cash', 'amount' => '7.00']],
    ];

    $this->withToken($token)->postJson('/api/v1/sales', $payload)->assertUnprocessable()
        ->assertJsonValidationErrors('Idempotency-Key', 'errors');
    $this->withHeader('Idempotency-Key', Str::uuid()->toString())
        ->postJson('/api/v1/sales', $payload + ['price' => '0.01'])
        ->assertUnprocessable()->assertJsonValidationErrors('price', 'errors');
    $this->call('POST', '/api/v1/sales', server: ['CONTENT_TYPE' => 'text/plain'], content: '{}')
        ->assertUnsupportedMediaType()->assertJsonPath('code', 'UNSUPPORTED_MEDIA_TYPE');
    $this->call('POST', '/api/v1/sales', server: ['CONTENT_TYPE' => 'application/json'], content: '{"lines":')
        ->assertBadRequest()->assertJsonPath('code', 'MALFORMED_JSON');
    $this->postJson('/api/v1/sales', $payload)->assertConflict()->assertJsonPath('code', 'INSUFFICIENT_STOCK');
    $this->assertDatabaseCount('transactions', 0);
    $this->assertDatabaseCount('inventory_movements', 0);
    expect($product->refresh()->stock())->toBe('1.0000');
});
