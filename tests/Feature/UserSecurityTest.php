<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;

/**
 * RNF-003: comprobar la protección de credenciales antes de construir el login.
 * La primera consulta prepara SQLite en memoria; cada caso revierte sus cambios.
 * Ambos algoritmos se prueban sin cambiar el HASH_DRIVER de la aplicación.
 */
uses(LazilyRefreshDatabase::class);

test('RNF-003 stores a verifiable password hash instead of plaintext', function (string $driver): void {
    $originalDriver = config('hashing.driver');
    config()->set('hashing.driver', $driver);

    $user = User::factory()->create(['password' => 'Example-password-123!']);
    $storedPassword = $user->fresh()->getAuthPassword();

    expect($storedPassword)->not->toBe('Example-password-123!')
        ->and(Hash::check('Example-password-123!', $storedPassword))->toBeTrue()
        ->and(Hash::check('Wrong-password', $storedPassword))->toBeFalse();

    config()->set('hashing.driver', $originalDriver);
})->with(['bcrypt', 'argon2id']);

test('RNF-003 keeps credentials out of serialized user data', function (): void {
    $user = User::factory()->create(['remember_token' => 'test-only-remember-token']);
    $serialized = $user->fresh()->toArray();

    expect($serialized)->toHaveKeys(['id', 'name', 'email'])
        ->not->toHaveKey('password')
        ->not->toHaveKey('remember_token');
});

test('RNF-003 preserves an existing password hash when updating profile data', function (): void {
    $user = User::factory()->create();
    $originalHash = $user->getAuthPassword();

    $user->update(['name' => 'Updated name', 'password' => $originalHash]);

    expect($user->fresh()->getAuthPassword())->toBe($originalHash)
        ->and(Hash::check('password', $user->getAuthPassword()))->toBeTrue();
});
