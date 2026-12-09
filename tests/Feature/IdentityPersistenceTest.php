<?php

use App\Models\AccessLog;
use App\Models\Customer;
use App\Models\Person;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('RF-004 refuses to change an access record through the database', function (string $operation): void {
    $log = AccessLog::query()->create(['attempted_username' => 'unknown', 'result' => 'failure']);

    expect(fn () => DB::transaction(function () use ($log, $operation): void {
        $query = DB::table('access_logs')->where('id', $log->getKey());

        match ($operation) {
            'update' => $query->update(['result' => 'success']),
            'delete' => $query->delete(),
        };
    }))->toThrow(QueryException::class);

    expect($log->refresh()->result)->toBe('failure');
})->with(['update', 'delete']);

test('RF-004 refuses to overwrite an access record with SQLite replace', function (): void {
    if (DB::getDriverName() !== 'sqlite') {
        $this->markTestSkipped('SQLite has its own REPLACE syntax.');
    }

    $log = AccessLog::query()->create(['attempted_username' => 'unknown', 'result' => 'failure']);

    expect(fn () => DB::statement(
        'INSERT OR REPLACE INTO access_logs (id, attempted_username, result) VALUES (?, ?, ?)',
        [$log->getKey(), 'unknown', 'success'],
    ))->toThrow(QueryException::class);

    expect($log->refresh()->result)->toBe('failure');
});

test('BR-030 allows multiple regular customers and only one generic customer', function (): void {
    Customer::factory()->count(2)->create();
    Customer::factory()->create(['is_generic' => true]);

    expect(fn () => DB::transaction(fn () => Customer::factory()->create(['is_generic' => true])))
        ->toThrow(UniqueConstraintViolationException::class);

    expect(Customer::query()->count())->toBe(3);
});

test('BR-008 accepts leading zeroes and rejects invalid identity digits', function (array $invalid): void {
    $person = Person::factory()->create(['dni' => '01234567', 'phone' => '012345']);

    expect(fn () => DB::transaction(fn () => DB::table('people')->where('id', $person->getKey())->update($invalid)))
        ->toThrow(QueryException::class);

    expect($person->refresh()->dni)->toBe('01234567')->and($person->phone)->toBe('012345');
})->with([
    'short DNI' => [['dni' => '0123456']],
    'DNI with a letter' => [['dni' => '0123456A']],
    'DNI with a non-ASCII digit' => [['dni' => '0123456７']],
    'short telephone' => [['phone' => '01234']],
    'unnormalized telephone' => [['phone' => '0123-456']],
]);

test('BR-001 and RF-003 reject invalid roles or attempt counters', function (array $invalid): void {
    $user = User::factory()->create();

    expect(fn () => DB::transaction(fn () => DB::table('users')->where('id', $user->getKey())->update($invalid)))
        ->toThrow(QueryException::class);

    expect($user->refresh()->role)->toBe('Employee')->and($user->failed_attempts)->toBe(0);
})->with([
    'unsupported role' => [['role' => 'Supervisor']],
    'incorrect role casing' => [['role' => 'employee']],
    'role with trailing space' => [['role' => 'Employee ']],
    'negative counter' => [['failed_attempts' => -1]],
]);

test('RF-004 only accepts recognized access outcomes', function (): void {
    expect(fn () => DB::transaction(fn () => AccessLog::query()->create([
        'attempted_username' => 'unknown', 'result' => 'Failure',
    ])))->toThrow(QueryException::class);

    expect(AccessLog::query()->count())->toBe(0);
});
