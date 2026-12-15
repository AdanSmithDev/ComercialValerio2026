<?php

use App\Models\AccessLog;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

dataset('module routes', [
    ['customers.index', 'Clientes', false],
    ['admin.employees.index', 'Empleados', true],
    ['admin.access-log.index', 'Bitácora', true],
    ['admin.settings.index', 'Parámetros', true],
    ['admin.categories.index', 'Categorías', true],
    ['products.index', 'Productos', false],
    ['admin.products.index', 'Administrar productos', true],
    ['inventory.index', 'Inventario', false],
    ['admin.inventory.movements.index', 'Movimientos de inventario', true],
    ['admin.inventory.alerts.index', 'Alertas de stock', true],
    ['sales.index', 'Historial de ventas', false],
    ['sales.create', 'Venta', false],
    ['orders.index', 'Seguimiento de pedidos', false],
    ['orders.create', 'Pedido a domicilio', false],
    ['orders.special.create', 'Pedido especial', false],
    ['admin.reports.daily', 'Reporte diario', true],
    ['admin.reports.monthly', 'Reporte mensual', true],
    ['admin.reports.rotation', 'Reporte de rotación', true],
]);

test('RNF-004 module pages enforce session and role', function (string $route, string $heading, bool $adminOnly): void {
    $url = route($route);
    $this->get($url)->assertRedirect(route('login'));

    $employee = User::factory()->create(['role' => 'Employee']);
    $response = $this->actingAs($employee)->get($url);
    if ($adminOnly) {
        $response->assertForbidden();
    } else {
        $response->assertOk()->assertSeeText($heading);
    }

    $admin = User::factory()->create(['role' => 'Administrator', 'is_active' => true]);
    $this->actingAs($admin)->get($url)->assertOk()->assertSeeText($heading);
})->with('module routes');

dataset('preview routes', [
    'orders.index', 'orders.create', 'orders.special.create',
    'admin.reports.daily', 'admin.reports.monthly',
    'admin.reports.rotation',
]);

test('RNF-004 serves preview fixtures only on explicitly marked requests in testing', function (string $route): void {
    $admin = User::factory()->create(['role' => 'Administrator']);
    config(['ui.demo' => true]);

    $this->actingAs($admin)->get(route($route))->assertOk()->assertDontSeeText('Demostración local.');
    $this->get(route($route, ['metis_demo' => 1]))->assertOk()->assertSeeText('Demostración local.');
})->with('preview routes');

test('RF-010 and RNF-004 dashboard summarizes persisted customers and excludes placeholders', function (): void {
    Customer::factory()->count(2)->create();
    Customer::factory()->create(['is_generic' => true]);
    $employee = User::factory()->create();

    $this->actingAs($employee)->get(route('dashboard'))->assertOk()
        ->assertViewHas('customerCount', 2)
        ->assertSeeText('Clientes registrados')
        ->assertSeeText('Nuevo cliente')
        ->assertSeeText('Resumen de ventas')
        ->assertSee('data-dashboard-charts=', false)
        ->assertDontSeeText('Alertas pendientes')
        ->assertDontSeeText('Notificaciones');

    $admin = User::factory()->create(['role' => 'Administrator']);
    $this->actingAs($admin)->get(route('admin.employees.index'))->assertOk()
        ->assertSeeText('Nuevo empleado')->assertDontSeeText('Altas de empleados');
    $this->get(route('admin.categories.index'))->assertOk()
        ->assertSeeText('Administrar productos');
});

test('RF-005 filters the actual access log without modifying entries', function (): void {
    $admin = User::factory()->create(['role' => 'Administrator', 'is_active' => true]);
    $employee = User::factory()->create(['role' => 'Employee']);
    AccessLog::query()->create(['user_id' => $employee->getKey(), 'attempted_username' => 'cuenta-exitosa', 'result' => 'success']);
    AccessLog::query()->create(['attempted_username' => 'cuenta-fallida', 'result' => 'failure']);

    $this->actingAs($admin)->get(route('admin.access-log.index', ['result' => 'failure']))
        ->assertOk()->assertSeeText('cuenta-fallida')->assertDontSeeText('cuenta-exitosa');
    $this->get(route('admin.access-log.index', ['user_id' => $employee->getKey(), 'from' => now()->toDateString()]))
        ->assertOk()->assertSeeText('cuenta-exitosa')->assertDontSeeText('cuenta-fallida');
    $this->from(route('admin.access-log.index'))->get(route('admin.access-log.index', ['result' => 'invalid']))
        ->assertSessionHasErrors('result');
    expect(AccessLog::query()->count())->toBe(2);
});
