<?php

use App\Actions\Inventory\RecordStockMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

test('RF-027 serializa dos escritores del mismo producto y rechaza la versión desactualizada', function (): void {
    $product = Product::factory()->create()->refresh();
    $actor = User::factory()->create();
    $version = $product->lock_version;
    $holder = DB::connection();
    $contender = DB::connectUsing('pgsql_contender', $holder->getConfig());

    $holder->beginTransaction();

    try {
        expect($contender->scalar('SELECT pg_backend_pid()'))->not->toBe($holder->scalar('SELECT pg_backend_pid()'));
        Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
        $contender->statement("SET lock_timeout TO '250ms'");

        expect(fn () => $contender->table('products')->where('id', $product->id)->lockForUpdate()->first())
            ->toThrow(QueryException::class, '55P03');

        app(RecordStockMovement::class)->handle($product, $actor, $version, 2, null, false, null);
        $holder->commit();
    } finally {
        if ($holder->transactionLevel() > 0) {
            $holder->rollBack();
        }
        $contender->disconnect();
    }

    expect(fn () => app(RecordStockMovement::class)->handle($product, $actor, $version, 2, null, false, null))
        ->toThrow(ValidationException::class, 'El stock cambió');
    expect($product->refresh()->stock_base)->toBe('12.0000');
    expect(DB::table('inventory_movements')->where('product_id', $product->id)->count())->toBe(1);
});
