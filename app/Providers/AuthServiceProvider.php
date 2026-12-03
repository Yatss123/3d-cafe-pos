<?php
namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\User;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->registerPolicies();

        Gate::define('admin', fn (User $user) => $user->isAdmin());
        Gate::define('employee', fn (User $user) => $user->isEmployee() || $user->isAdmin());

        Gate::define('manage-pos', fn (User $user) => $user->isAdmin());
        Gate::define('manage-users', fn (User $user) => $user->isAdmin());
        Gate::define('manage-cash-register', fn (User $user) => true); // both roles can operate their register
        Gate::define('view-all-registers', fn (User $user) => $user->isAdmin());
        Gate::define('view-reports', fn (User $user) => $user->isAdmin());
        Gate::define('manage-inventory', fn (User $user) => $user->isAdmin());
        Gate::define('view-audit', fn (User $user) => $user->isAdmin());
        Gate::define('manage-expenses', fn (User $user) => $user->isAdmin());
        Gate::define('void-expense', fn (User $user) => $user->isAdmin());
    }
}
