<?php

namespace App\Providers;

use App\Contracts\AuditLogInterface;
use App\Contracts\PaymentMethodInterface;
use App\Contracts\ModuleInterface;
use App\Contracts\ServiceInterface;
use App\Contracts\PlanInterface;
use App\Contracts\SubscriptionInterface;
use App\Models\User;
use App\Models\AuditLog;
use App\Observers\AuditLogObserver;
use Illuminate\Database\Eloquent\Model;
use App\Repositories\AuditLogRepository;
use App\Repositories\PaymentMethodRepository;
use App\Repositories\ModuleRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\PlanRepository;
use App\Repositories\SubscriptionRepository;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Permission;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AuditLogInterface::class, AuditLogRepository::class);
        $this->app->bind(PaymentMethodInterface::class, PaymentMethodRepository::class);
        $this->app->bind(ModuleInterface::class, ModuleRepository::class);
        $this->app->bind(ServiceInterface::class, ServiceRepository::class);
        $this->app->bind(PlanInterface::class, PlanRepository::class);
        $this->app->bind(SubscriptionInterface::class, SubscriptionRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-super-admin', fn (User $user): bool => $user->canAccessSuperAdmin());

        foreach (glob(app_path('Models/*.php')) ?: [] as $modelPath) {
            $modelClass = 'App\\Models\\'.pathinfo($modelPath, PATHINFO_FILENAME);

            if ($modelClass !== AuditLog::class && is_subclass_of($modelClass, Model::class)) {
                $modelClass::observe(AuditLogObserver::class);
            }
        }

        Permission::observe(AuditLogObserver::class);
    }
}
