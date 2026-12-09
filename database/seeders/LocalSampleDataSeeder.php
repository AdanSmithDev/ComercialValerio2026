<?php

namespace Database\Seeders;

use App\Actions\Catalog\SaveProduct;
use App\Actions\Inventory\RecordStockMovement;
use App\Domain\Catalog\ProductType;
use App\Models\Category;
use App\Models\Person;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LocalSampleDataSeeder extends Seeder
{
    public function run(SaveProduct $saveProduct, RecordStockMovement $record): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Los datos de prueba solo se cargan en desarrollo o durante las pruebas.');
        }

        $actor = User::query()->where('role', 'Administrator')->where('is_active', true)->oldest('id')->first();
        if ($actor === null) {
            throw new RuntimeException('Crea una cuenta administradora local antes de cargar los datos de prueba.');
        }

        DB::transaction(function () use ($saveProduct, $record, $actor): void {
            $this->customers();

            $categories = [];
            foreach (['Abarrotes', 'Vestimenta', 'Venta a granel'] as $label) {
                $name = '[Prueba] '.$label;
                $category = Category::query()->firstOrCreate(['name_key' => Category::nameKey($name)], [
                    'name' => $name,
                    'description' => 'Categoría de prueba para el entorno local.',
                ]);
                $categories[$label] = $category->refresh();
            }

            $stock = ['stock' => 4, 'is_active' => true];
            $products = [
                ['Abarrotes', 'Arroz de 1 kg', ProductType::Fixed, 'unidad', '4.80', 24, 5, [], [], 12],
                ['Abarrotes', 'Aceite de 900 ml', ProductType::Fixed, 'unidad', '9.50', 2, 6, [], [], 0],
                ['Abarrotes', 'Azúcar rubia de 1 kg', ProductType::Fixed, 'unidad', '4.30', 15, 4, [], [], 0],
                ['Abarrotes', 'Agua de 20 L', ProductType::Fixed, 'bidón', '15.00', 8, 3, [], [], 5],
                ['Vestimenta', 'Polo de algodón', ProductType::Clothing, 'unidad', '22.50', 0, 5, ['S' => $stock, 'M' => $stock, 'L' => $stock], [], 3],
                ['Vestimenta', 'Delantal escolar', ProductType::Clothing, 'unidad', '28.00', 0, 10, ['M' => $stock, 'L' => $stock], [], 0],
                ['Venta a granel', 'Quinua', ProductType::Fractional, 'kg', null, 0, 1, [], [
                    '0.2500' => ['price' => '4.25', 'is_active' => true],
                    '0.5000' => ['price' => '8.00', 'is_active' => true],
                ], 12],
                ['Venta a granel', 'Tela de algodón', ProductType::Fractional, 'm', null, 0, 2, [], [
                    '0.5000' => ['price' => '5.00', 'is_active' => true],
                    '1.0000' => ['price' => '9.50', 'is_active' => true],
                ], 8],
            ];

            foreach ($products as [$section, $label, $type, $unit, $price, $opening, $threshold, $sizes, $formats, $incoming]) {
                $name = '[Prueba] '.$label;
                $category = $categories[$section];
                if (! $category->is_active || Product::query()->where('name_key', Product::nameKey($name))->exists()) {
                    continue;
                }

                $categoryId = (int) $category->getKey();
                $product = $saveProduct->handle(null, $type, $categoryId, [
                    'category_id' => $categoryId, 'name' => $name, 'unit' => $unit,
                    'description' => 'Registro de prueba para el entorno local.',
                    'standard_price' => $price, 'stock_threshold' => $threshold,
                ], $opening, $sizes, $formats, $actor, 0);

                if ($incoming > 0) {
                    $variantId = match ($type) {
                        ProductType::Fixed => null,
                        ProductType::Clothing => (int) $product->sizes()->where('size', 'M')->firstOrFail()->getKey(),
                        ProductType::Fractional => (int) $product->presentations()->orderBy('base_quantity')->firstOrFail()->getKey(),
                    };
                    $record->handle($product, $actor, $product->refresh()->lock_version, $incoming, $variantId, false, 'Ingreso de prueba');
                    $record->handle($product, $actor, $product->refresh()->lock_version, 1, $variantId, true, 'Ajuste de prueba por revisión de existencias');
                }
            }
        }, 3);
    }

    private function customers(): void
    {
        $customers = [
            ['99184001', 'Rosa', 'Mendoza', 'Pasaje Las Flores 120'],
            ['99184002', 'Luis', 'Vega', 'Jirón Los Cedros 85'],
            ['99184003', 'Marta', 'Ramos', 'Avenida Los Olivos 205'],
            ['99184004', 'José', 'Salas', 'Calle Las Gardenias 40'],
        ];

        foreach ($customers as [$dni, $firstName, $lastName, $address]) {
            $person = Person::query()->firstOrCreate(
                ['dni' => $dni],
                ['first_names' => $firstName, 'last_names' => '[Prueba] '.$lastName],
            );

            if ($person->wasRecentlyCreated) {
                $person->customer()->create(['address' => $address.' (prueba)']);
            }
        }
    }
}
