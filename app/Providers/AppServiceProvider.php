<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach (['manage-users', 'import-data', 'update-weights', 'run-calculation', 'view-history'] as $ability) {
            Gate::define($ability, fn (User $user) => $user->is_active && $user->role === UserRole::AdminPusat);
        }

        Gate::define('export-report', fn (User $user) => $user->is_active);
    }
}
