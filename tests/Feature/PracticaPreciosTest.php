<?php

use App\Actions\Commerce\CommercialStock;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('BR-025 aplica el precio mayorista a toda la cantidad comprada', function (): void {
    $producto = Product::factory()->create([
        'standard_price' => '5.50',
        'wholesale_enabled' => true,
        'wholesale_price' => '4.80',
        'wholesale_min_quantity' => 12,
        'stock_base' => '50',
    ]);

    $cantidad = 20;

    $resultado = app(CommercialStock::class)
        ->snapshot($producto, null, $cantidad);

    expect($resultado['unit_price'])->toBe('4.80')
        ->and($resultado['subtotal'])->toBe('96.00');
});
