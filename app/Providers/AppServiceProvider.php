<?php

namespace App\Providers;

use App\Contracts\AuditLogInterface;
use App\Models\User;
use App\Repositories\AuditLogRepository;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AuditLogInterface::class, AuditLogRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-super-admin', fn (User $user): bool => $user->canAccessSuperAdmin());
    }
}
