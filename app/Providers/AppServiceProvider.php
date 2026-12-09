<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('access-administration', static fn (User $user): bool => $user->role === 'Administrator' && $user->is_active);

        Paginator::useBootstrapFive();

        Gate::define('preview-metis', static fn (User $user): Response => config('ui.demo') === true
            && app()->environment('testing')
            && request()->boolean('metis_demo')
                ? Response::allow()
                : Response::denyAsNotFound());
        Blade::if('metisDemo', static fn (): bool => Gate::allows('preview-metis'));
    }
}
