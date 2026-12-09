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
    'sales.index', 'sales.create',
    'orders.index', 'orders.create', 'orders.special.create',
    'admin.reports.daily', 'admin.reports.monthly',
    'admin.reports.rotation',
]);

test('RNF-004 each preview is hidden from normal navigation and blocked by direct URL', function (string $route): void {
    $admin = User::factory()->create(['role' => 'Administrator']);
    config(['ui.demo' => true]);

    $this->actingAs($admin)->get(route('dashboard'))->assertOk()
        ->assertDontSee(route($route), false);
    $this->get(route($route))->assertNotFound();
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
        ->assertDontSeeText('Resumen de ventas')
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
