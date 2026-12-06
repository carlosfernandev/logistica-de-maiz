<?php

namespace App\Providers;

use App\Models\PersonalAccessToken;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        JsonResource::withoutWrapping();
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        Gate::define('confirm-price', fn (User $user): bool => $user->rol === 'Jefe');
        Gate::define('manage-finances', fn (User $user): bool => $user->rol === 'Jefe');
        Gate::define('manage-users', fn (User $user): bool => in_array($user->rol, ['Jefe', 'Admin'], true));

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(20)->by($request->ip() ?: 'unknown'));
        RateLimiter::for('tenant-signup', fn (Request $request) => Limit::perHour(10)->by($request->ip() ?: 'unknown'));
    }
}
