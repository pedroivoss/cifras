<?php

namespace App\Providers;

use App\Models\User;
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
        Gate::define('manage-songs', fn (User $user) => $user->canManageSongs());
        Gate::define('manage-users', fn (User $user) => $user->is_admin);
        // Tags organizam a biblioteca inteira: por enquanto só administradores criam/editam/excluem.
        Gate::define('manage-tags', fn (User $user) => $user->is_admin);
    }
}
