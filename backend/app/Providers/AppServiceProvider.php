<?php

namespace App\Providers;

use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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

        Gate::define('confirm-price', fn (User $user): bool => $user->rol === 'Jefe');
        Gate::define('manage-finances', fn (User $user): bool => $user->rol === 'Jefe');
        Gate::define('manage-users', fn (User $user): bool => in_array($user->rol, ['Jefe', 'Admin'], true));
    }
}
