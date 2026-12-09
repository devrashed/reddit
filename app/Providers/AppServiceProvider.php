<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        RedirectIfAuthenticated::redirectUsing(fn (Request $request) => $request->user()?->isAdministrator()
            ? route('admin.dashboard')
            : route('dashboard'));

        Gate::before(function (User $user): ?bool {
            // Only the protected, active super-administrator identity bypasses
            // individual permission checks. Everyone else falls through to the
            // registry-backed gate definitions, which default to deny.
            return $user->isSuperAdministrator() ? true : null;
        });

        foreach (array_keys(config('rbac.permissions', [])) as $permission) {
            Gate::define($permission, fn (User $user): bool => $user->hasPermissionTo($permission));
        }
    }
}
