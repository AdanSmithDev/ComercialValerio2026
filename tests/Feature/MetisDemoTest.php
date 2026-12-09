<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('RNF-004 exposes Metis fixtures in testing only when explicitly requested', function (): void {
    $this->actingAs(User::factory()->create(['role' => 'Employee']));

    config(['ui.demo' => false]);
    $this->get(route('sales.index', ['metis_demo' => 1]))->assertNotFound();

    config(['ui.demo' => true]);
    $this->get(route('sales.index'))->assertNotFound();
    $this->get(route('sales.index', ['metis_demo' => 1]))
        ->assertOk()
        ->assertSee('data-metis-demo="sales.index"', false)
        ->assertSeeText('Demostración local.');
    $this->get(route('admin.settings.index', ['metis_demo' => 1]))->assertForbidden();
});

test('RNF-004 keeps previews out of the server used by local and production operators', function (string $environment, bool $allowed): void {
    config(['ui.demo' => true]);
    $this->app->instance('env', $environment);

    $response = $this->actingAs(User::factory()->create(['role' => 'Employee']))
        ->get(route('sales.index', ['metis_demo' => 1]));

    if ($allowed) {
        $response->assertOk()->assertSee('data-metis-demo="sales.index"', false);
    } else {
        $response->assertNotFound();
    }
})->with([['testing', true], ['local', false], ['production', false]]);
