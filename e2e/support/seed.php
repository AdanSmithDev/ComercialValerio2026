<?php

use App\Models\User;
use Database\Seeders\GenericCustomerSeeder;
use Database\Seeders\LocalSampleDataSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = config('database.connections.sqlite.database');

if (! $app->environment('testing')
    || config('database.default') !== 'sqlite'
    || filled(config('database.connections.sqlite.url'))
    || ! is_string($database)
    || ! str_starts_with(basename(dirname($database)), 'cv-playwright-')
    || realpath(dirname(dirname($database))) !== realpath(sys_get_temp_dir())
    || ! is_file($database)
    || filesize($database) !== 0
) {
    throw new RuntimeException('La semilla solo admite la base SQLite temporal de Playwright.');
}

$status = Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);

if ($status !== 0) {
    fwrite(STDERR, Artisan::output());
    exit($status);
}

User::factory()->create(['name' => 'Administrador E2E', 'username' => 'e2e-admin', 'role' => 'Administrator', 'is_active' => true]);
User::factory()->create(['name' => 'Empleado E2E', 'username' => 'e2e-employee', 'role' => 'Employee', 'is_active' => true]);
User::factory()->count(16)->create(['role' => 'Employee', 'is_active' => true]);

$app->call([$app->make(GenericCustomerSeeder::class), 'run']);
$app->call([$app->make(LocalSampleDataSeeder::class), 'run']);
