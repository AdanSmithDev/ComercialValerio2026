<?php

namespace App\Providers;

use App\Actions\Documents\ReceiptWhatsAppProvider;
use App\Actions\Documents\SimulatedWhatsAppProvider;
use App\Http\Clients\MetaWhatsAppProvider;
use App\Models\User;
use App\Policies\SalePolicy;
use Illuminate\Auth\Access\Response;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use LogicException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ReceiptWhatsAppProvider::class, static fn (): ReceiptWhatsAppProvider => Config::string('services.whatsapp.provider') === 'meta' ? new MetaWhatsAppProvider : new SimulatedWhatsAppProvider);
    }

    public function boot(): void
    {
        if ($this->app->isProduction() && DB::connection()->getDriverName() !== 'pgsql') {
            throw new LogicException('Producción requiere una conexión PostgreSQL.');
        }

        Gate::define('access-administration', static fn (User $user): bool => $user->role === 'Administrator' && $user->is_active);
        Gate::define('access-sales', [SalePolicy::class, 'access']);

        foreach (['api-read' => 60, 'api-write' => 20] as $name => $limit) {
            RateLimiter::for($name, static fn (Request $request): Limit => Limit::perMinute($limit)->by(
                $request->user() instanceof User ? $request->user()->id : $request->ip(),
            ));
        }

        Paginator::useBootstrapFive();

        Gate::define('preview-metis', static fn (User $user): Response => config('ui.demo') === true
            && app()->environment('testing')
            && request()->boolean('metis_demo')
                ? Response::allow()
                : Response::denyAsNotFound());
        Blade::if('metisDemo', static fn (): bool => Gate::allows('preview-metis'));
    }
}
