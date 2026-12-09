<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(LazilyRefreshDatabase::class);

test('BR-052 bootstraps the first administrator with an Argon2id password', function (): void {
    $this->artisan('app:bootstrap-administrator')
        ->expectsQuestion('Nombre', 'Ada Valerio')
        ->expectsQuestion('Usuario', 'ada')
        ->expectsQuestion('Correo', 'ada@example.test')
        ->expectsQuestion('Contraseña (no se muestra)', 'Long-private-password-123')
        ->assertSuccessful();

    $user = User::query()->firstOrFail();
    expect($user->role)->toBe('Administrator')
        ->and($user->is_active)->toBeTrue()
        ->and($user->getAuthPassword())->toStartWith('$argon2id$')
        ->and(Hash::check('Long-private-password-123', $user->getAuthPassword()))->toBeTrue();
});

test('BR-052 refuses to create a second bootstrap account', function (): void {
    User::factory()->create();

    $this->artisan('app:bootstrap-administrator')->assertFailed();
    expect(User::query()->count())->toBe(1);
});
