<?php

use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SaleController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::prefix('v1')->name('api.v1.')->middleware('auth:sanctum')->group(function (): void {
    Route::middleware(['throttle:api-read', CheckAbilities::class.':products:read'])->group(function (): void {
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/{productId}', [ProductController::class, 'show'])->whereNumber('productId')->name('products.show');
    });

    Route::post('/sales', SaleController::class)
        ->middleware(['throttle:api-write', CheckAbilities::class.':sales:write'])->name('sales.store');
});
