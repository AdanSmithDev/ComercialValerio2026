<?php

use App\Models\AccessLog;
use App\Models\Customer;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(LazilyRefreshDatabase::class);

beforeEach(function (): void {
    $this->administrator = User::factory()->create(['role' => 'Administrator', 'username' => 'administradora']);
    $this->identity = ['first_names' => 'Ana María', 'last_names' => 'Pérez', 'dni' => '25143210', 'phone' => '+51 (989) 765-432'];
});

test('RF-006 CU-04 genera el usuario, guarda la contraseña elegida y muestra las credenciales una vez', function (): void {
    $this->actingAs($this->administrator);
    $this->get(route('admin.employees.create'))->assertOk()->assertSeeText('Nuevo empleado');
    $password = 'N7!vr8#Zq2';
    $this->post(route('admin.employees.store'), $this->identity + [
        'role' => 'Administrator', 'is_active' => 0, 'username' => 'usuario-ignorado',
        'password' => $password, 'password_confirmation' => $password,
    ])->assertRedirectToRoute('admin.employees.index')->assertCookie('employee_provisional_password', $password);

    $employee = User::query()->where('role', 'Employee')->sole();
    expect($employee->is_active)->toBeTrue()
        ->and($employee->name)->toBe('Ana María Pérez')
        ->and($employee->username)->toBe('ana.perez')
        ->and($employee->person->dni)->toBe('25143210')
        ->and($employee->person->phone)->toBe('51989765432')
        ->and(Hash::check($password, $employee->getAuthPassword()))->toBeTrue()
        ->and(password_get_info($employee->getAuthPassword())['algoName'])->toBe('argon2id');

    $page = $this->withCookie('employee_provisional_password', $password)->get(route('admin.employees.index'))->assertOk()
        ->assertSeeText($password)->assertSeeText('Clave provisional')->assertCookieExpired('employee_provisional_password');
    expect($page->headers->get('Cache-Control'))->toContain('no-store');
    $this->get(route('admin.employees.index'))->assertOk()->assertDontSeeText($password);

    $this->post(route('logout'))->assertRedirectToRoute('login');
    $this->post(route('login.store'), ['username' => $employee->username, 'password' => $password])
        ->assertRedirectToRoute('dashboard');
    $this->assertAuthenticatedAs($employee);
});

test('RF-006 CU-04 admite empleados sin apellido y distingue a los homónimos', function (): void {
    $identity = $this->identity;
    unset($identity['last_names']);
    $identity += ['password' => 'N7!vr8#Zq2', 'password_confirmation' => 'N7!vr8#Zq2'];
    $this->actingAs($this->administrator)->post(route('admin.employees.store'), $identity)
        ->assertRedirectToRoute('admin.employees.index');
    $this->post(route('admin.employees.store'), array_replace($identity, ['last_names' => '', 'dni' => '25143211']))
        ->assertRedirectToRoute('admin.employees.index');

    $this->assertDatabaseHas('people', ['dni' => '25143210', 'last_names' => '']);
    $this->assertDatabaseHas('users', ['username' => 'ana', 'name' => 'Ana María']);
    $this->assertDatabaseHas('users', ['username' => 'ana.2', 'name' => 'Ana María']);
});

test('RF-006 valida los diez caracteres y la confirmación sin devolver los secretos al formulario', function (): void {
    $this->actingAs($this->administrator)->post(route('admin.employees.store'), $this->identity + [
        'password' => 'corta', 'password_confirmation' => 'distinta',
    ])->assertSessionHasErrors(['password', 'password_confirmation'])
        ->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.password_confirmation');

    $this->post(route('admin.employees.store'), $this->identity + [
        'password' => 'N7!vr8#Zq2x', 'password_confirmation' => 'N7!vr8#Zq2x',
    ])->assertSessionHasErrors('password');
    $this->post(route('admin.employees.store'), $this->identity)->assertSessionHasErrors(['password', 'password_confirmation']);
    $this->assertDatabaseCount('users', 1)->assertDatabaseCount('people', 0);
});

test('RF-006 rejects duplicate identity and invalid phone without creating an account', function (): void {
    Person::factory()->create(['dni' => $this->identity['dni']]);
    $this->actingAs($this->administrator)
        ->post(route('admin.employees.store'), array_replace($this->identity, ['phone' => 'abc']))
        ->assertSessionHasErrors(['dni', 'phone']);

    $this->assertDatabaseCount('users', 1);
});

test('RF-007 CU-05 and RF-013 edit a legacy account and filter by name or phone', function (): void {
    $employee = User::factory()->create(['username' => 'ana']);
    $this->actingAs($this->administrator)->get(route('admin.employees.edit', $employee))->assertOk();
    $this->put(route('admin.employees.update', $employee), $this->identity)->assertRedirectToRoute('admin.employees.index');
    $personId = $employee->refresh()->person_id;
    $this->put(route('admin.employees.update', $employee), array_replace($this->identity, ['first_names' => 'Natalia']))
        ->assertRedirectToRoute('admin.employees.index');
    expect($employee->refresh()->person_id)->toBe($personId)->and($employee->username)->toBe('ana');

    User::factory()->create(['name' => 'Listado ajeno']);
    foreach (['nATALIA', '(989) 765'] as $search) {
        $this->get(route('admin.employees.index', ['q' => $search, 'status' => 'active']))->assertOk()
            ->assertSeeText('Natalia Pérez')->assertSeeText('25143210')->assertSeeText('51989765432')
            ->assertDontSeeText('Listado ajeno');
    }
});

test('RF-008 CU-06 blocks an inactive account and repeated requests keep the chosen state', function (): void {
    $employee = User::factory()->create(['username' => 'operadora']);
    $this->actingAs($this->administrator)->get(route('admin.employees.status.confirm', $employee))
        ->assertOk()->assertSeeText('Desactivar empleado');
    $this->patch(route('admin.employees.status', $employee), ['is_active' => 0])->assertRedirectToRoute('admin.employees.index');
    $this->patch(route('admin.employees.status', $employee), ['is_active' => 0])->assertRedirectToRoute('admin.employees.index');
    expect($employee->refresh()->is_active)->toBeFalse();
    $this->actingAs($employee)->get(route('dashboard'))->assertRedirectToRoute('login');
    $this->assertGuest();
    $this->post(route('login.store'), ['username' => 'operadora', 'password' => 'password'])->assertSessionHasErrors('username');

    $this->actingAs($this->administrator)->patch(route('admin.employees.status', $employee), ['is_active' => 1])
        ->assertRedirectToRoute('admin.employees.index');
    $this->post(route('logout'));
    $this->post(route('login.store'), ['username' => 'operadora', 'password' => 'password'])->assertRedirectToRoute('dashboard');
    $this->assertAuthenticatedAs($employee);
});

test('RF-009 CU-07 cambia la contraseña, desbloquea el acceso y conserva el usuario existente', function (): void {
    $employee = User::factory()->create(['username' => 'original', 'failed_attempts' => 3, 'locked_until' => now()->addMinute()]);
    $oldHash = $employee->getAuthPassword();
    $route = route('admin.employees.credentials', $employee);
    $this->actingAs($this->administrator)->get(route('admin.employees.credentials.edit', $employee))->assertOk();
    $this->patch($route, [])->assertSessionHasErrors('password');
    expect($employee->refresh()->getAuthPassword())->toBe($oldHash);

    $password = 'Q7!f9#Lm2x';
    $this->patch($route, ['username' => 'renovada', 'password' => $password, 'password_confirmation' => $password])
        ->assertRedirectToRoute('admin.employees.index')->assertCookie('employee_provisional_password', $password);
    expect($employee->refresh()->locked_until)->toBeNull()->and($employee->failed_attempts)->toBe(0)
        ->and($employee->username)->toBe('original');
    $this->withCookie('employee_provisional_password', $password)->get(route('admin.employees.index'))->assertSeeText($password);
    $this->get(route('admin.employees.index'))->assertDontSeeText($password);

    $this->post(route('logout'));
    $this->post(route('login.store'), ['username' => 'original', 'password' => 'password'])->assertSessionHasErrors('username');
    $this->post(route('login.store'), ['username' => 'original', 'password' => $password])->assertRedirectToRoute('dashboard');
});

test('RF-009 CU-07 completa el usuario de una cuenta anterior sin nombre de acceso', function (): void {
    $person = Person::factory()->create(['first_names' => 'Ángel Luis', 'last_names' => 'Vega Rojas']);
    $employee = User::factory()->for($person)->create(['username' => null]);
    $password = 'Q7!f9#Lm2x';
    $route = route('admin.employees.credentials', $employee);

    $this->actingAs($this->administrator)->patch($route, ['password' => $password, 'password_confirmation' => $password])
        ->assertRedirectToRoute('admin.employees.index')
        ->assertCookie('employee_provisional_password', $password);
    expect($employee->refresh()->username)->toBe('angel.vega')
        ->and(Hash::check($password, $employee->getAuthPassword()))->toBeTrue();

    $legacy = User::factory()->create(['username' => null, 'name' => 'Rosa Luz']);
    $this->patch(route('admin.employees.credentials', $legacy), ['password' => $password, 'password_confirmation' => $password])
        ->assertRedirectToRoute('admin.employees.index');
    expect($legacy->refresh()->username)->toBe('rosa');
});

test('BR-007 and BR-052 protect administrator accounts and prevent employee mutations', function (): void {
    $peer = User::factory()->create(['role' => 'Administrator']);
    $this->actingAs($this->administrator);
    foreach ([$peer, $this->administrator] as $target) {
        $this->get(route('admin.employees.edit', $target))->assertForbidden();
        $this->put(route('admin.employees.update', $target), $this->identity)->assertForbidden();
        $this->patch(route('admin.employees.status', $target), ['is_active' => 0])->assertForbidden();
        $this->patch(route('admin.employees.credentials', $target), ['username' => 'forbidden'])->assertForbidden();
        $this->delete(route('admin.employees.destroy', $target))->assertForbidden();
    }
    $this->actingAs(User::factory()->create())->get(route('admin.employees.create'))->assertForbidden();
    $this->post(route('admin.employees.store'), $this->identity)->assertForbidden();
});

test('RF-026 CU-08 protects audit history and preserves the identity shared by a customer', function (): void {
    $person = Person::factory()->create();
    $linked = User::factory()->for($person)->create();
    $customer = Customer::factory()->for($person)->create();
    $empty = User::factory()->for(Person::factory())->create();
    $audited = User::factory()->create();
    AccessLog::query()->create(['user_id' => $audited->id, 'attempted_username' => 'operadora', 'result' => 'success']);

    $this->actingAs($this->administrator)->get(route('admin.employees.delete.confirm', $audited))
        ->assertOk()->assertSeeText('Bitácora de accesos');
    $this->delete(route('admin.employees.destroy', $audited))->assertSessionHasErrors('employee');
    $this->assertDatabaseHas('users', ['id' => $audited->id]);
    $this->assertDatabaseHas('access_logs', ['user_id' => $audited->id]);

    $this->delete(route('admin.employees.destroy', $linked))->assertRedirectToRoute('admin.employees.index');
    $this->assertDatabaseMissing('users', ['id' => $linked->id]);
    $this->assertDatabaseHas('customers', ['id' => $customer->id, 'person_id' => $person->id]);
    $this->get(route('admin.employees.delete.confirm', $empty))->assertOk()->assertSeeText('La eliminación de esta cuenta es definitiva.');
    $this->delete(route('admin.employees.destroy', $empty))->assertRedirectToRoute('admin.employees.index');
    $this->assertDatabaseMissing('users', ['id' => $empty->id]);
    $this->assertDatabaseMissing('people', ['id' => $empty->person_id]);
});
