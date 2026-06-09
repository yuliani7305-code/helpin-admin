<?php

namespace App\Providers;

use App\Models\AdminUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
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
        Schema::defaultStringLength(191);

        // Share authenticated admin to all views (fallback — middleware also does this)
        View::composer('*', function ($view) {
            if (Auth::guard('admin')->check()) {
                $view->with('authAdmin', Auth::guard('admin')->user());
            }
        });

        // Gates for role-based access
        Gate::define('super-admin', function (AdminUser $admin) {
            return $admin->role === 'super_admin';
        });

        Gate::define('finance', function (AdminUser $admin) {
            return in_array($admin->role, ['super_admin', 'finance_team']);
        });

        Gate::define('manage-users', function (AdminUser $admin) {
            return in_array($admin->role, ['super_admin', 'admin_staff']);
        });
    }
}
