<?php

namespace Database\Seeders;

use App\Actions\Auth\AttemptLogin;
use App\Actions\Catalog\SaveProduct;
use App\Actions\Commerce\CommercialStock;
use App\Actions\Customers\SaveCustomer;
use App\Actions\Employees\ManageEmployeeAccount;
use App\Actions\Inventory\RecordStockMovement;
use App\Actions\Orders\ManageOrder;
use App\Actions\Sales\CancelSale;
use App\Actions\Sales\RegisterSale;
use App\Domain\Catalog\ProductType;
use App\Models\Category;
use App\Models\CommercialTransaction;
use App\Models\Customer;
use App\Models\Person;
use App\Models\Product;
use App\Models\SystemParameter;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;
use RuntimeException;

class LocalCommercialDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('La carga de demostración solo está disponible en un entorno local o de pruebas.');
        }

        $connection = DB::connection();
        if (app()->environment('local') && ($connection->getDriverName() !== 'pgsql'
            || ! in_array($connection->getConfig('host'), ['127.0.0.1', '::1', 'localhost'], true))) {
            throw new RuntimeException('La carga de demostración requiere una conexión a PostgreSQL en esta máquina.');
        }

        DB::transaction(function (): void {
            $admin = User::query()->where('role', 'Administrator')->where('is_active', true)->oldest('id')->lockForUpdate()->firstOrFail();

            if (CommercialTransaction::query()->where('submission_id', $this->submission('sale', 0))->exists()) {
                return;
            }

            $this->call(GenericCustomerSeeder::class);
            $this->renamePreviousSamples();
            $customers = $this->customers();
            $employees = $this->employees();
            $specialMinimum = SystemParameter::positiveInteger('SPECIAL_ORDER_MIN_YARNS', 1);
            $catalog = $this->catalog($admin, $specialMinimum);
            $now = now()->toImmutable();

            $this->sales($now, $customers, $employees, $catalog);
            $this->orders($now, $customers, $employees, $catalog, $specialMinimum);
        }, 3);
    }

    private function renamePreviousSamples(): void
    {
        $categories = [
            '[Prueba] Abarrotes' => 'Despensa básica',
            '[Prueba] Vestimenta' => 'Vestimenta escolar',
            '[Prueba] Venta a granel' => 'Granos y telas al peso',
        ];
        foreach ($categories as $previous => $name) {
            $category = Category::query()->where('name', $previous)->first();
            if ($category !== null && ! Category::query()->where('name_key', Category::nameKey($name))->exists()) {
                $category->update(['name' => $name, 'description' => null]);
            }
        }

        $products = [
            '[Prueba] Aceite de 900 ml' => 'Aceite vegetal de cocina 900 ml',
            '[Prueba] Agua de 20 L' => 'Agua de mesa en bidón de 20 L',
            '[Prueba] Arroz de 1 kg' => 'Arroz extra de 1 kg',
            '[Prueba] Azúcar rubia de 1 kg' => 'Azúcar rubia natural de 1 kg',
            '[Prueba] Delantal escolar' => 'Delantal escolar de algodón',
            '[Prueba] Polo de algodón' => 'Polo básico de algodón',
            '[Prueba] Quinua' => 'Quinua blanca a granel',
            '[Prueba] Tela de algodón' => 'Tela de algodón por metro',
        ];
        foreach ($products as $previous => $name) {
            $product = Product::query()->where('name', $previous)->first();
            if ($product !== null && ! Product::query()->where('name_key', Product::nameKey($name))->exists()) {
                $product->update(['name' => $name, 'description' => null]);
            }
        }

        foreach (Person::query()->whereIn('dni', ['99184001', '99184002', '99184003', '99184004'])->get() as $person) {
            if (str_starts_with($person->last_names, '[Prueba] ')) {
                $person->update(['last_names' => substr($person->last_names, strlen('[Prueba] '))]);
            }

            $customer = $person->customer()->first();
            if ($customer !== null && str_ends_with($customer->address, ' (prueba)')) {
                $customer->update(['address' => substr($customer->address, 0, -strlen(' (prueba)'))]);
            }
        }
    }

    /** @return list<Customer> */
    private function customers(): array
    {
        $save = app(SaveCustomer::class);
        $customers = [];
        foreach ([
            ['Alma', 'Mendoza Ríos', 'Pasaje Las Flores 120'],
            ['Marco', 'Vega Salas', 'Jirón Los Cedros 85'],
            ['Teresa', 'Ramos Paredes', 'Avenida Los Olivos 205'],
            ['Diego', 'Salas Cruz', 'Calle Las Gardenias 40'],
            ['Lucía', 'Navarro Ortiz', 'Pasaje Los Cerezos 18'],
            ['Bruno', 'Soto Valdez', 'Jirón Santa Rosa 56'],
            ['Inés', 'Paredes Silva', 'Avenida Las Palmeras 141'],
            ['Julia', 'Reyes Quispe', 'Calle Las Dalias 27'],
        ] as $index => [$firstNames, $lastNames, $address]) {
            $customers[] = $save->handle([
                'first_names' => $firstNames, 'last_names' => $lastNames,
                'dni' => (string) (99020401 + $index), 'phone' => sprintf('000000%03d', 201 + $index), 'address' => $address,
            ]);
        }

        return $customers;
    }

    /** @return list<User> */
    private function employees(): array
    {
        $accounts = app(ManageEmployeeAccount::class);
        $login = app(AttemptLogin::class);
        $staff = [];
        foreach ([
            ['Daniela', 'Torres Mena'],
            ['Mateo', 'Rivas Flores'],
            ['Elena', 'Salazar Ruiz'],
        ] as $index => [$firstNames, $lastNames]) {
            [$employee, $password] = $accounts->create([
                'first_names' => $firstNames, 'last_names' => $lastNames,
                'dni' => (string) (99020501 + $index), 'phone' => sprintf('000000%03d', 301 + $index),
            ]);
            $login->handle((string) $employee->username, $password, '127.0.0.1', null);
            $staff[] = $employee;
        }
        $login->handle('caja.turno', 'sin acceso', '127.0.0.1', null);

        return $staff;
    }

    /** @return array{lantern: Product, water: Product, yarn: Product, shirt: Product, cable: Product} */
    private function catalog(User $admin, int $minimum): array
    {
        $save = app(SaveProduct::class);
        $inventory = app(RecordStockMovement::class);
        $hardware = $this->category('Ferretería ligera');
        $delivery = $this->category('Bebidas y reparto');
        $textiles = $this->category('Mercería y confección');
        $create = static fn (Category $category, ProductType $type, string $name, string $unit, ?string $price, int $opening, int $threshold, array $options = [], array $sizes = [], array $presentations = []): Product => $save->handle(
            null, $type, $category->id,
            ['category_id' => $category->id, 'name' => $name, 'unit' => $unit, 'standard_price' => $price, 'stock_threshold' => $threshold, ...$options],
            $opening, $sizes, $presentations, $admin, 0,
        );

        $lantern = $create($hardware, ProductType::Fixed, 'Linterna recargable compacta 2 W', 'unidad', '19.90', 140, 8);
        $water = $create($delivery, ProductType::Fixed, 'Bidón retornable de agua de 20 L', 'bidón', '16.00', 180, 10, [
            'for_order' => true, 'order_type' => 'Delivery', 'wholesale_enabled' => true, 'wholesale_min_quantity' => 3, 'wholesale_price' => '14.00',
        ]);
        $yarn = $create($textiles, ProductType::Fixed, 'Ovillo de algodón mercerizado de 100 g', 'ovillo', '10.50', max(160, 10 * ($minimum + 5)), 12, [
            'for_order' => true, 'order_type' => 'Special', 'wholesale_enabled' => true, 'wholesale_min_quantity' => 8, 'wholesale_price' => '8.50',
        ]);
        $shirt = $create($textiles, ProductType::Clothing, 'Polo de trabajo azul petróleo', 'unidad', '27.00', 0, 8, sizes: [
            'M' => ['stock' => 70, 'is_active' => true], 'L' => ['stock' => 60, 'is_active' => true],
        ]);
        $cable = $create($hardware, ProductType::Fractional, 'Cable dúplex flexible 2 × 16 AWG', 'm', null, 0, 8, presentations: [
            '0.5000' => ['price' => '2.75', 'is_active' => true],
            '1.0000' => ['price' => '5.00', 'is_active' => true],
        ]);
        $inventory->handle($cable, $admin, $cable->refresh()->lock_version, 120, $cable->presentations()->where('base_quantity', '1.0000')->sole()->id, false, 'Ingreso de rollo al almacén');

        $tape = $create($hardware, ProductType::Fixed, 'Cinta aislante negra de 19 mm × 10 m', 'rollo', '4.50', 10, 6);
        $inventory->handle($tape, $admin, $tape->refresh()->lock_version, 6, null, true, 'Ajuste por recuento de anaquel');

        return ['lantern' => $lantern, 'water' => $water, 'yarn' => $yarn, 'shirt' => $shirt, 'cable' => $cable->refresh()];
    }

    private function category(string $name): Category
    {
        return Category::query()->firstOrCreate(['name_key' => Category::nameKey($name)], ['name' => $name]);
    }

    /**
     * @param  list<Customer>  $customers
     * @param  list<User>  $employees
     * @param  array{lantern: Product, water: Product, yarn: Product, shirt: Product, cable: Product}  $catalog
     */
    private function sales(CarbonImmutable $now, array $customers, array $employees, array $catalog): void
    {
        $sales = app(RegisterSale::class);
        $stock = app(CommercialStock::class);
        $medium = $catalog['shirt']->sizes()->where('size', 'M')->sole()->id;
        $large = $catalog['shirt']->sizes()->where('size', 'L')->sole()->id;
        $halfMeter = $catalog['cable']->presentations()->where('base_quantity', '0.5000')->sole()->id;
        $baskets = [
            [[$catalog['water'], 2, null], [$catalog['lantern'], 1, null]],
            [[$catalog['cable'], 4, $halfMeter], [$catalog['lantern'], 1, null]],
            [[$catalog['shirt'], 1, $medium], [$catalog['water'], 1, null]],
            [[$catalog['yarn'], 5, null], [$catalog['cable'], 2, $halfMeter]],
            [[$catalog['water'], 3, null], [$catalog['shirt'], 1, $large]],
            [[$catalog['lantern'], 2, null], [$catalog['cable'], 5, $halfMeter]],
        ];
        $index = 0;
        foreach ([27 => 2, 23 => 1, 19 => 3, 15 => 2, 12 => 4, 9 => 2, 7 => 2, 6 => 3, 5 => 4, 4 => 2, 3 => 5, 2 => 3, 1 => 6, 0 => 5] as $days => $count) {
            for ($slot = 0; $slot < $count; $slot++, $index++) {
                $time = $this->orderTime($now, $days, 30 + 12 * ($count - $slot));
                $lines = [];
                $total = BigDecimal::zero();
                foreach ($baskets[$index % count($baskets)] as [$product, $quantity, $variant]) {
                    $lines[] = ['product_id' => $product->id, 'variant_id' => $variant, 'quantity' => $quantity];
                    $total = $total->plus($stock->snapshot($product, $variant, $quantity)['subtotal']);
                }

                $actor = $employees[$index % count($employees)];
                $buyer = $index % 9 === 0 ? null : $customers[$index % count($customers)]->id;
                $key = $this->submission('sale', $index);
                $payments = $this->payments($total, $index);
                $sale = Carbon::withTestNow($time, fn (): CommercialTransaction => $sales->handle($actor, $key, $buyer, $lines, $payments));

                if (in_array($index, [8, 24], true)) {
                    Carbon::withTestNow($time->addMinutes(5), static fn () => app(CancelSale::class)->handle($sale->id, $actor, 'Se corrigió el pedido del cliente'));
                }
            }
        }
    }

    /**
     * @param  list<Customer>  $customers
     * @param  list<User>  $employees
     * @param  array{water: Product, yarn: Product}  $catalog
     */
    private function orders(CarbonImmutable $now, array $customers, array $employees, array $catalog, int $minimum): void
    {
        $orders = app(ManageOrder::class);
        foreach ([25, 21, 17, 13, 9, 7, 5, 4, 3, 2, 1, 0, 0, 0] as $index => $days) {
            $time = $this->orderTime($now, $days, 145 - $index * 4);
            $special = $index % 3 === 1;
            $product = $special ? $catalog['yarn'] : $catalog['water'];
            $quantity = $special ? $minimum + 2 + $index % 4 : 1 + $index % 4;
            $actor = $employees[$index % count($employees)];
            $buyer = $customers[$index % count($customers)];
            $voucher = ! $special && $index === 6;
            $lines = [['product_id' => $product->id, 'variant_id' => null, 'quantity' => $quantity]];
            $notes = $special ? 'Separar los ovillos por color.' : 'Avisar al llegar a la dirección.';
            $order = Carbon::withTestNow($time, fn (): CommercialTransaction => $orders->create(
                $actor, $special ? 'Special' : 'Delivery', $buyer->id, $this->submission('order', $index), $lines, $voucher, $notes,
            ));

            if ($index === 8) {
                $lines[0]['quantity']++;
                Carbon::withTestNow($time->addMinutes(12)->min($now), static fn () => $orders->update($order->id, $actor, 0, $lines, false, 'Entregar por la entrada principal.'));
                $order->refresh();
            }
            if (in_array($index, [5, 11], true)) {
                Carbon::withTestNow($time->addMinutes(25)->min($now), static fn () => $orders->cancel($order->id, $actor, $order->refresh()->lock_version, 'El cliente pidió cancelar.'));
            } elseif ($index < 12) {
                $payments = $this->payments(BigDecimal::of($order->net_amount), $index + 2);
                Carbon::withTestNow($time->addMinutes(40)->min($now), static fn () => $orders->deliver($order->id, $actor, $order->refresh()->lock_version, $payments));
            }
        }
    }

    private function orderTime(CarbonImmutable $now, int $days, int $minutes): CarbonImmutable
    {
        if ($days > 0) {
            return $now->subDays($days)->setTime(15, 0)->subMinutes($minutes);
        }

        $elapsed = $now->getTimestamp() - $now->startOfDay()->getTimestamp();

        return $now->subSeconds(intdiv($elapsed * $minutes, 180));
    }

    /** @return array<string, string> */
    private function payments(BigDecimal $total, int $index): array
    {
        if ($index % 5 === 0) {
            $cash = $total->dividedBy(2, 2, RoundingMode::Down);

            return ['Cash' => (string) $cash, 'Yape' => (string) $total->minus($cash)->toScale(2)];
        }

        $methods = ['Cash', 'Yape', 'Card', 'Transfer'];

        return [$methods[$index % count($methods)] => (string) $total->toScale(2)];
    }

    private function submission(string $type, int $index): string
    {
        return Uuid::uuid5(Uuid::NAMESPACE_URL, "comercial-valerio/local-commercial-data/v1/$type/$index")->toString();
    }
}
