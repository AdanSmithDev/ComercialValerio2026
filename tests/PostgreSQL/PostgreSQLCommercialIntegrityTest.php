<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\User;
use Database\Seeders\GenericCustomerSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

test('DP-010 alinea una clave heredada sin habilitar el borrado en cascada', function (): void {
    DB::statement('ALTER TABLE public.access_logs DROP CONSTRAINT access_logs_user_id_foreign');
    DB::statement('ALTER TABLE public.access_logs ADD CONSTRAINT access_logs_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES public.users (id) ON DELETE RESTRICT');

    $migration = require database_path('migrations/2026_12_09_164056_align_identity_foreign_key_delete_policy.php');
    $migration->up();

    expect(DB::scalar("SELECT confdeltype FROM pg_constraint
        WHERE conrelid = 'public.access_logs'::regclass AND conname = 'access_logs_user_id_foreign'"))->toBe('a');
});

test('PostgreSQL alinea la secuencia después de importar una clave explícita', function (): void {
    $importedId = (int) DB::table('users')->max('id') + 100;
    User::factory()->create(['id' => $importedId]);
    DB::statement('ALTER SEQUENCE public.users_id_seq RESTART WITH 1');

    $migration = require database_path('migrations/2026_12_09_151024_align_postgresql_primary_key_sequences.php');
    $migration->up();
    expect(User::factory()->create()->id)->toBe($importedId + 1);

    $migration->up();
    expect(User::factory()->create()->id)->toBe($importedId + 2);
});

test('BR-016 y BR-018 distinguen existencias enteras y fraccionables', function (): void {
    $fixed = Product::factory()->create();
    $fractional = Product::factory()->create([
        'type' => 'Fractional', 'standard_price' => null, 'stock_base' => '1.2500',
    ]);

    expect(fn () => DB::transaction(fn () => DB::table('products')->where('id', $fixed->id)->update(['stock_base' => '1.2500'])))
        ->toThrow(QueryException::class, 'products_fixed_stock_integral');
    expect($fractional->refresh()->stock())->toBe('1.2500');
});

test('BR-017 suma tallas activas e inactivas sin cargar sus modelos', function (): void {
    $firstSize = ProductSize::factory()->create(['stock' => 7]);
    ProductSize::factory()->create(['product_id' => $firstSize->product_id, 'size' => 'XL', 'stock' => 3, 'is_active' => false]);
    $product = Product::query()->findOrFail($firstSize->product_id);

    expect($product->stock())->toBe('10')
        ->and($product->relationLoaded('sizes'))->toBeFalse()
        ->and($product->load('sizes')->stock())->toBe('10');
});

test('BR-030 protege el cliente genérico mediante restricciones de PostgreSQL', function (): void {
    $this->seed(GenericCustomerSeeder::class);
    $generic = Customer::query()->where('is_generic', true)->sole();

    expect(fn () => DB::transaction(fn () => DB::table('customers')->where('id', $generic->id)->update(['is_active' => false])))
        ->toThrow(QueryException::class, 'customers_generic_active');
    expect(fn () => DB::transaction(fn () => DB::table('customers')->where('id', $generic->id)->update(['is_generic' => false])))
        ->toThrow(QueryException::class, 'conserva su identidad y su registro');
    expect(fn () => DB::transaction(fn () => DB::table('customers')->where('id', $generic->id)->delete()))
        ->toThrow(QueryException::class, 'conserva su identidad y su registro');
});

test('BR-019 rechaza existencias PostgreSQL con valor NaN', function (): void {
    $product = Product::factory()->create();

    expect(fn () => DB::transaction(fn () => DB::table('products')->where('id', $product->id)->update(['stock_base' => 'NaN'])))
        ->toThrow(QueryException::class, 'products_finite_numeric');
});

test('RF-030 acepta una venta con pagos combinados y conserva el comprobante al cancelarla', function (): void {
    $tx = pgCommercialTransaction();
    $paymentMethod = DB::table('payment_methods')->where('code', 'Yape')->value('id');
    pgCommercialPayment($tx, '6.00');
    DB::table('transaction_payments')->insert(['transaction_id' => $tx, 'payment_method_id' => $paymentMethod, 'amount' => '4.00']);
    pgCheckCommercialConstraints();

    DB::table('transaction_documents')->insert(['transaction_id' => $tx]);
    DB::table('transactions')->where('id', $tx)->update([
        'status' => 'Cancelled',
        'cancelled_at' => '2026-12-09 15:05:00',
        'cancelled_by' => User::factory()->create()->id,
        'cancellation_reason' => 'Registro duplicado',
    ]);
    pgCheckCommercialConstraints();

    expect(DB::table('transaction_documents')->where('transaction_id', $tx)->exists())->toBeTrue();
    expect(DB::table('transactions')->where('id', $tx)->value('status'))->toBe('Cancelled');
});

test('RF-030 rechaza una venta incompleta al confirmar el agregado', function (string $defect, string $message): void {
    $before = DB::table('transactions')->count();

    expect(fn () => DB::transaction(function () use ($defect): void {
        $tx = pgCommercialTransaction(withSubtype: $defect !== 'subtype', lineTotal: $defect === 'subtotal' ? '9.00' : '10.00');

        if ($defect !== 'missing_payment') {
            pgCommercialPayment($tx, $defect === 'payment' ? '9.99' : '10.00');
        }

        pgCheckCommercialConstraints();
    }))->toThrow(QueryException::class, $message);

    expect(DB::table('transactions')->count())->toBe($before);
})->with([
    'subtipo ausente' => ['subtype', 'requiere su registro de venta'],
    'subtotal distinto' => ['subtotal', 'debe cuadrar con el bruto'],
    'pago ausente' => ['missing_payment', 'deben cuadrar con el neto'],
    'pago insuficiente' => ['payment', 'deben cuadrar con el neto'],
]);

test('RF-030 protege el cuadre ante cambios directos a las filas hijas', function (): void {
    $tx = pgCommercialTransaction();
    pgCommercialPayment($tx, '10.00');
    pgCheckCommercialConstraints();

    expect(fn () => DB::transaction(function () use ($tx): void {
        DB::table('transaction_payments')->where('transaction_id', $tx)->delete();
        pgCheckCommercialConstraints();
    }))->toThrow(QueryException::class, 'deben cuadrar con el neto');
    expect(fn () => DB::transaction(function () use ($tx): void {
        DB::table('transaction_items')->where('transaction_id', $tx)->delete();
        pgCheckCommercialConstraints();
    }))->toThrow(QueryException::class, 'detalle de una transacción cerrada');
    expect(fn () => DB::transaction(function () use ($tx): void {
        DB::table('sales')->where('transaction_id', $tx)->delete();
        pgCheckCommercialConstraints();
    }))->toThrow(QueryException::class, 'requiere su registro de venta');
});

test('RF-033 conserva la cabecera y el detalle de una venta cerrada', function (): void {
    $tx = pgCommercialTransaction();
    pgCommercialPayment($tx, '10.00');
    pgCheckCommercialConstraints();

    expect(fn () => DB::transaction(fn () => DB::table('transactions')->where('id', $tx)
        ->update(['notes' => 'Cambiar la nota histórica'])))
        ->toThrow(QueryException::class, 'cabecera de una transacción cerrada');

    expect(fn () => DB::transaction(fn () => DB::table('transaction_items')->where('transaction_id', $tx)
        ->update(['product_name' => 'Cambiar el nombre histórico'])))
        ->toThrow(QueryException::class, 'detalle de una transacción cerrada');
});

test('RF-035 permite editar el detalle y los importes de un pedido en proceso', function (): void {
    $tx = pgCommercialTransaction(type: 'Order');
    pgCheckCommercialConstraints();

    DB::table('transaction_items')->where('transaction_id', $tx)->update(['unit_price' => '12.00', 'subtotal' => '12.00']);
    DB::table('transactions')->where('id', $tx)->update(['gross_amount' => '12.00', 'net_amount' => '12.00']);
    pgCheckCommercialConstraints();

    expect(DB::table('transactions')->where('id', $tx)->value('net_amount'))->toBe('12.00');
});

test('RF-034 exige cliente identificado en el pedido', function (): void {
    $generic = Customer::factory()->create(['is_generic' => true]);

    expect(fn () => DB::transaction(function () use ($generic): void {
        pgCommercialTransaction(type: 'Order', customer: $generic);
        pgCheckCommercialConstraints();
    }))->toThrow(QueryException::class, 'requiere un cliente identificado');
});

test('RF-036 admite el pago y comprobante al entregar con repartidor', function (): void {
    $tx = pgCommercialTransaction(type: 'Order');
    pgCheckCommercialConstraints();

    expect(fn () => DB::transaction(function () use ($tx): void {
        pgCommercialPayment($tx, '10.00');
        pgCheckCommercialConstraints();
    }))->toThrow(QueryException::class, 'solo admite pagos al entregarse');
    expect(fn () => DB::transaction(fn () => DB::table('transaction_documents')->insert(['transaction_id' => $tx])))
        ->toThrow(QueryException::class, 'requiere una venta completada o un pedido entregado');

    $delivery = ['status' => 'Delivered', 'finalized_at' => '2026-12-09 15:05:00'];
    expect(fn () => DB::transaction(function () use ($tx, $delivery): void {
        DB::table('transactions')->where('id', $tx)->update($delivery);
        pgCommercialPayment($tx, '10.00');
        pgCheckCommercialConstraints();
    }))->toThrow(QueryException::class, 'debe identificar al repartidor');

    DB::table('transactions')->where('id', $tx)->update($delivery);
    DB::table('orders')->where('transaction_id', $tx)->update(['delivered_by' => User::factory()->create()->id]);
    pgCommercialPayment($tx, '10.00');
    DB::table('transaction_documents')->insert(['transaction_id' => $tx]);
    pgCheckCommercialConstraints();

    expect(fn () => DB::transaction(fn () => DB::table('transactions')->where('id', $tx)
        ->update(['status' => 'InProgress', 'finalized_at' => null])))
        ->toThrow(QueryException::class, 'Transición de estado no válida');
});

function pgCommercialTransaction(
    string $type = 'Sale',
    ?Customer $customer = null,
    bool $withSubtype = true,
    string $lineTotal = '10.00',
): int {
    $customer ??= Customer::factory()->create();
    $isSale = $type === 'Sale';
    $occurredAt = '2026-12-09 15:00:00';
    $tx = DB::table('transactions')->insertGetId([
        'type' => $type,
        'status' => $isSale ? 'Completed' : 'InProgress',
        'customer_id' => $customer->id,
        'employee_id' => User::factory()->create()->id,
        'customer_name' => 'Cliente de prueba',
        'customer_document' => '12345678',
        'occurred_at' => $occurredAt,
        'finalized_at' => $isSale ? $occurredAt : null,
        'gross_amount' => '10.00',
        'net_amount' => '10.00',
    ]);

    if ($withSubtype) {
        if ($isSale) {
            DB::table('sales')->insert(['transaction_id' => $tx]);
        } else {
            DB::table('orders')->insert(['transaction_id' => $tx, 'type' => 'Delivery', 'delivery_address' => 'Av. Principal 123']);
        }
    }

    $product = Product::factory()->create();
    DB::table('transaction_items')->insert([
        'transaction_id' => $tx,
        'line_number' => 1,
        'product_id' => $product->id,
        'product_name' => $product->name,
        'product_type' => $product->type->value,
        'category_name' => $product->category->name,
        'unit' => $product->unit,
        'quantity' => 1,
        'base_quantity' => '1.0000',
        'unit_price' => $lineTotal,
        'subtotal' => $lineTotal,
    ]);

    return $tx;
}

function pgCommercialPayment(int $tx, string $amount): void
{
    DB::table('transaction_payments')->insert([
        'transaction_id' => $tx,
        'payment_method_id' => DB::table('payment_methods')->where('code', 'Cash')->value('id'),
        'amount' => $amount,
    ]);
}

function pgCheckCommercialConstraints(): void
{
    DB::statement('SET CONSTRAINTS commercial_integrity IMMEDIATE');
    DB::statement('SET CONSTRAINTS commercial_integrity DEFERRED');
}
