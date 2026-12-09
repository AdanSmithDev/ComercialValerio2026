<?php

use App\Actions\Catalog\ManageCategoryStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(LazilyRefreshDatabase::class);

test('BR-016 to BR-019 tie each variant to the appropriate product and reject invalid stock', function (): void {
    $fixed = Product::factory()->create();
    $clothing = Product::factory()->create(['type' => 'Clothing', 'stock_base' => 0]);

    DB::table('product_sizes')->insert(['product_id' => $clothing->id, 'size' => 'M', 'stock' => 6]);

    expect(fn () => DB::table('product_sizes')->insert(['product_id' => $fixed->id, 'size' => 'S']))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('product_sizes')->insert(['product_id' => $clothing->id, 'size' => 'M']))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('products')->where('id', $clothing->id)->update(['stock_base' => 1]))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('products')->where('id', $fixed->id)->update(['stock_base' => -1]))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('products')->where('id', $fixed->id)->update(['type' => 'Clothing', 'stock_base' => 0]))
        ->toThrow(QueryException::class);
});

test('BR-051 and RF-016 reactivate clothing by the sum of its sizes', function (): void {
    $category = Category::factory()->create();
    $product = Product::factory()->for($category)->create(['type' => 'Clothing', 'stock_base' => 0]);
    DB::table('product_sizes')->insert(['product_id' => $product->id, 'size' => 'M', 'stock' => 6]);

    $action = app(ManageCategoryStatus::class);
    $action->handle($category, false, false);
    $action->handle($category, true, true);

    expect($product->refresh()->status->value)->toBe('Active');
});

test('BR-021 and BR-022 keep stock movements immutable and allow only one pending alert', function (): void {
    $product = Product::factory()->create();
    $user = User::factory()->create();
    $movement = DB::table('inventory_movements')->insertGetId([
        'product_id' => $product->id,
        'product_type' => 'Fixed',
        'user_id' => $user->id,
        'type' => 'Entry',
        'quantity' => 1,
        'base_quantity' => '1.0000',
        'unit' => 'unidad',
    ]);

    expect(fn () => DB::table('inventory_movements')->where('id', $movement)->delete())
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('inventory_movements')->where('id', $movement)->update(['quantity' => 2]))
        ->toThrow(QueryException::class);

    $alert = ['product_id' => $product->id, 'stock_base' => 1, 'stock_threshold' => 2];
    $first = DB::table('stock_alerts')->insertGetId($alert);
    expect(fn () => DB::table('stock_alerts')->insert($alert))->toThrow(QueryException::class);

    DB::table('stock_alerts')->where('id', $first)->update(['processed_at' => DB::raw('created_at'), 'processed_by' => $user->id]);
    DB::table('stock_alerts')->insert($alert);
    expect(DB::table('stock_alerts')->whereNull('processed_at')->count())->toBe(1);
});
