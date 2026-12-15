<?php

use App\Models\Customer;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\GenericCustomerSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('RF-010 CU-09 both roles can create a customer with normalized phone and a unique DNI', function (): void {
    $employee = User::factory()->create(['role' => 'Employee', 'is_active' => true]);

    $this->actingAs($employee)->get(route('customers.create'))->assertOk()->assertSeeText('Nuevo cliente');
    $this->post(route('customers.store'), [
        'first_names' => 'Ana María',
        'last_names' => 'Pérez',
        'dni' => '12345678',
        'phone' => '+57 300 123 4567',
        'address' => 'Calle 10 # 2-30',
    ])->assertRedirect(route('customers.index'));

    $customer = Customer::query()->with('person')->firstOrFail();
    expect($customer->is_active)->toBeTrue()
        ->and($customer->person->dni)->toBe('12345678')
        ->and($customer->person->phone)->toBe('573001234567');

    $this->post(route('customers.store'), [
        'first_names' => 'Otro', 'last_names' => 'Nombre', 'dni' => '12345678',
        'address' => 'Otra calle',
    ])->assertSessionHasErrors('dni');
    expect(Customer::query()->count())->toBe(1);
});

test('RF-010 CU-09 invalid data cannot create partial people or customers', function (): void {
    $this->actingAs(User::factory()->create(['role' => 'Administrator']))
        ->post(route('customers.store'), [
            'first_names' => 'Ana', 'last_names' => '', 'dni' => '123',
            'phone' => '12', 'address' => '',
        ])->assertSessionHasErrors(['last_names', 'dni', 'phone', 'address']);

    expect(Person::query()->count())->toBe(0)->and(Customer::query()->count())->toBe(0);
});

test('RF-011 CU-10 editing a customer keeps identity and allows the same DNI', function (): void {
    $customer = Customer::factory()->create();
    $originalPersonId = $customer->person_id;
    $this->actingAs(User::factory()->create(['role' => 'Employee']))
        ->put(route('customers.update', $customer), [
            'first_names' => 'Luisa', 'last_names' => 'Gómez',
            'dni' => $customer->person->dni, 'phone' => '', 'address' => 'Nueva dirección',
        ])->assertRedirect(route('customers.index'));

    $customer->refresh();
    expect($customer->person_id)->toBe($originalPersonId)
        ->and($customer->person->first_names)->toBe('Luisa')
        ->and($customer->person->phone)->toBeNull()
        ->and($customer->address)->toBe('Nueva dirección');
});

test('RF-012 CU-11 inactive customers remain in history and can be reactivated', function (): void {
    $customer = Customer::factory()->create();
    $this->actingAs(User::factory()->create(['role' => 'Employee']))
        ->patch(route('customers.status', $customer))->assertRedirect(route('customers.index'));
    expect($customer->fresh()->is_active)->toBeFalse();
    $this->get(route('customers.index', ['status' => 'inactive']))
        ->assertOk()->assertSeeText($customer->person->dni);
    $this->patch(route('customers.status', $customer))->assertRedirect(route('customers.index'));
    expect($customer->fresh()->is_active)->toBeTrue();
});

test('RF-013 customers filter by partial name or phone and status', function (): void {
    $visible = Customer::factory()->create(['is_active' => true]);
    $visible->person->update(['first_names' => 'María', 'last_names' => 'Valerio', 'phone' => '3001234567']);
    $hidden = Customer::factory()->create(['is_active' => false]);
    $hidden->person->update(['first_names' => 'Pedro', 'last_names' => 'Rojas', 'phone' => '3019999999']);
    $this->actingAs(User::factory()->create(['role' => 'Employee']))
        ->get(route('customers.index', ['q' => 'mar', 'status' => 'active']))
        ->assertOk()->assertSeeText($visible->person->dni)->assertDontSeeText($hidden->person->dni);
    $this->get(route('customers.index', ['q' => '3019']))
        ->assertOk()->assertSeeText($hidden->person->dni)->assertDontSeeText($visible->person->dni);
    $this->get(route('customers.index', ['status' => 'invalid']))->assertSessionHasErrors('status');
});

test('RNF-003 customer forms require authentication and reject inactive accounts', function (): void {
    $this->get(route('customers.create'))->assertRedirect(route('login'));
    $this->post(route('customers.store'), [])->assertRedirect(route('login'));

    $inactive = User::factory()->create(['role' => 'Employee', 'is_active' => false]);
    $this->actingAs($inactive)->get(route('customers.create'))->assertRedirectToRoute('login');
    $this->assertGuest();
    $this->actingAs($inactive)->post(route('customers.store'), [])->assertRedirectToRoute('login');
    $this->assertGuest();
});

test('BR-030 generic customer is seeded once and cannot be edited or deactivated', function (): void {
    $this->seed(GenericCustomerSeeder::class);
    $this->seed(GenericCustomerSeeder::class);
    $generic = Customer::query()->where('is_generic', true)->firstOrFail();
    expect(Customer::query()->where('is_generic', true)->count())->toBe(1);

    $this->actingAs(User::factory()->create(['role' => 'Administrator']))
        ->get(route('customers.edit', $generic))->assertForbidden();
    $this->patch(route('customers.status', $generic))->assertForbidden();
    $this->delete(route('customers.destroy', $generic))->assertForbidden();
    $this->post(route('customers.store'), [
        'first_names' => 'Otro', 'last_names' => 'Cliente',
        'dni' => '00000000', 'address' => 'Calle 1',
    ])->assertSessionHasErrors('dni');
});

test('RF-026 CU-12 restricts deletion to administrators and preserves identity shared with an employee', function (): void {
    $customer = Customer::factory()->create();
    $shared = Customer::factory()->create();
    $employee = User::factory()->create(['role' => 'Employee', 'person_id' => $shared->person_id]);

    $this->actingAs($employee)->get(route('customers.delete.confirm', $customer))->assertForbidden();
    $this->delete(route('customers.destroy', $customer))->assertForbidden();
    $this->assertModelExists($customer);

    $this->actingAs(User::factory()->create(['role' => 'Administrator']))
        ->get(route('customers.delete.confirm', $customer))->assertOk()->assertSeeText('Eliminar cliente');
    $this->delete(route('customers.destroy', $customer))->assertRedirectToRoute('customers.index');
    $this->assertModelMissing($customer);
    $this->assertDatabaseMissing('people', ['id' => $customer->person_id]);
    $this->delete(route('customers.destroy', $shared))->assertRedirectToRoute('customers.index');
    $this->assertModelMissing($shared);
    $this->assertDatabaseHas('people', ['id' => $shared->person_id]);
    $this->assertModelExists($employee);
});
