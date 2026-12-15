<?php

use App\Models\Category;
use App\Models\CommercialTransaction;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\LocalCommercialDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('RF-030 a RF-048 carga actividad local con historial, documentos y reportes sin duplicar la carga', function (): void {
    Storage::fake('local');
    $admin = User::factory()->create(['role' => 'Administrator']);
    $category = Category::factory()->create(['name' => '[Prueba] Abarrotes']);
    $product = Product::factory()->create(['category_id' => $category->id, 'name' => '[Prueba] Agua de 20 L']);

    $this->seed(LocalCommercialDataSeeder::class);
    $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Agua de mesa en bidón de 20 L']);
    $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Despensa básica']);
    $this->assertDatabaseHas('transactions', ['type' => 'Sale', 'status' => 'Completed']);
    $this->assertDatabaseHas('transactions', ['type' => 'Sale', 'status' => 'Cancelled']);
    $this->assertDatabaseHas('transactions', ['type' => 'Order', 'status' => 'InProgress']);
    $this->assertDatabaseHas('transactions', ['type' => 'Order', 'status' => 'Delivered']);
    $this->assertDatabaseHas('transactions', ['type' => 'Order', 'status' => 'Cancelled']);
    $this->assertDatabaseHas('purchase_orders', ['version' => 2]);
    $this->assertDatabaseHas('access_logs', ['attempted_username' => 'daniela.torres', 'result' => 'success']);

    $this->actingAs($admin);
    $this->get(route('dashboard'))->assertOk()->assertSee('data-activity-chart', false)->assertSee('data-stock-chart', false)
        ->assertViewHas('dashboardCharts', function (array $charts): bool {
            $sales = CommercialTransaction::query()->where('status', 'Completed')->sum('net_amount');
            expect($charts['revenue'])->toHaveCount(365)
                ->and(array_sum(array_column($charts['revenue'], 'sales')))->toBe((int) round($sales * 100))
                ->and($charts['orders'])->toBe(['Delivered' => 10, 'InProgress' => 2, 'Cancelled' => 2])
                ->and($charts['categories'])->not->toBeEmpty()
                ->and($charts['inStock'])->toBeGreaterThan(0);

            return true;
        });
    $this->get(route('admin.reports.daily'))->assertOk()->assertSeeText('Ventas')->assertSeeText('Pagos por medio');
    $buyer = Customer::query()->whereHas('person', fn ($person) => $person->where('dni', '99020401'))->firstOrFail();
    $this->get(route('customers.history', $buyer))->assertOk()->assertSeeText('Pedido #');
    $sale = CommercialTransaction::query()->where('status', 'Completed')->firstOrFail();
    $this->get(route('transactions.receipt', $sale))->assertOk()->assertHeader('Content-Type', 'application/pdf');

    $count = CommercialTransaction::query()->count();
    $this->seed(LocalCommercialDataSeeder::class);
    expect(CommercialTransaction::query()->count())->toBe($count);
});
