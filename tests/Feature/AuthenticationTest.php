<?php

use App\Models\AccessLog;
use App\Models\SystemParameter;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

uses(LazilyRefreshDatabase::class);

test('RF-001 and RF-002 allow active staff to sign in and out', function (string $role): void {
    $user = User::factory()->create(['username' => 'staff', 'role' => $role]);
    $this->post('/login', ['username' => 'staff', 'password' => 'password'])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
    $dashboard = $this->get('/dashboard')
        ->assertOk()
        ->assertSee($role === 'Administrator' ? 'Acceso de Administrador' : 'Acceso de Empleado')
        ->assertSee('Clientes registrados')
        ->assertSee('favicon.ico?v=valerio')
        ->assertDontSeeText('Interfaz basada en Metis');
    if ($role === 'Employee') {
        $dashboard->assertDontSee('Empleados');
    } else {
        $dashboard->assertSee('Empleados');
    }
    expect(AccessLog::query()->where('result', 'success')->count())->toBe(1);
    $this->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
})->with(['Administrator', 'Employee']);

test('RF-001 sends guests to login and authenticated staff to the dashboard from home', function (): void {
    $this->get('/')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/')->assertRedirect('/dashboard');
});

test('RF-003 and RF-004 lock repeated failures and log unknown users', function (): void {
    SystemParameter::query()->where('key', 'LOGIN_MAX_ATTEMPTS')->update(['value' => '2']);
    $user = User::factory()->create(['username' => 'staff']);
    $this->post('/login', ['username' => 'unknown', 'password' => 'wrong'])->assertSessionHasErrors('username');
    $this->post('/login', ['username' => 'staff', 'password' => 'wrong'])->assertSessionHasErrors('username');
    $this->post('/login', ['username' => 'staff', 'password' => 'wrong'])->assertSessionHasErrors('username');
    $this->post('/login', ['username' => 'staff', 'password' => 'password'])->assertSessionHasErrors('username');
    expect($user->fresh()->locked_until)->not->toBeNull()
        ->and(AccessLog::query()->count())->toBe(4)
        ->and(AccessLog::query()->whereNull('user_id')->count())->toBe(1);
    $this->assertGuest();
});

test('RF-003 clears the counter on success and lets a temporary lock expire', function (): void {
    $user = User::factory()->create(['username' => 'staff', 'failed_attempts' => 2, 'locked_until' => now()->subMinute()]);
    $this->post('/login', ['username' => 'staff', 'password' => 'password'])->assertRedirect('/dashboard');
    expect($user->fresh()->failed_attempts)->toBe(0)
        ->and($user->fresh()->locked_until)->toBeNull();
});

test('BR-002 rejects inactive accounts and protects the dashboard', function (): void {
    User::factory()->create(['username' => 'staff', 'is_active' => false]);
    $this->get('/dashboard')->assertRedirect('/login');
    $this->post('/login', ['username' => 'staff', 'password' => 'password'])->assertSessionHasErrors('username');
    $this->assertGuest();
});

test('BR-006 rejects an existing non Argon2id hash without exposing an error', function (): void {
    $user = User::factory()->create(['username' => 'legacy']);
    DB::table('users')->where('id', $user->getKey())->update(['password' => Hash::driver('bcrypt')->make('password')]);

    $this->post('/login', ['username' => 'legacy', 'password' => 'password'])
        ->assertSessionHasErrors('username');
    $this->assertGuest();
});

test('BR-004 allows access when audit writing fails and shows the incident to the administrator', function (): void {
    config(['cache.stores.file' => ['driver' => 'array']]);
    Log::spy();
    $employee = User::factory()->create(['username' => 'operador']);
    AccessLog::creating(static fn () => throw new RuntimeException('Bitácora no disponible'));

    $this->post(route('login.store'), ['username' => 'operador', 'password' => 'password'])->assertRedirectToRoute('dashboard');
    $this->assertAuthenticatedAs($employee);
    $this->get(route('dashboard'))->assertOk()->assertDontSeeText('La bitácora no pudo registrar un acceso');
    $admin = User::factory()->create(['role' => 'Administrator']);
    $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSeeText('La bitácora no pudo registrar un acceso');
    Log::shouldHaveReceived('critical')->once();
});
