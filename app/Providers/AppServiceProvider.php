<?php

namespace App\Providers;

use App\Contracts\AdelyaRepositoryInterface;
use App\Contracts\AuditLogInterface;
use App\Contracts\ModuleInterface;
use App\Contracts\OrganizationInterface;
use App\Contracts\PaymentMethodInterface;
use App\Contracts\PlanInterface;
use App\Contracts\ServiceInterface;
use App\Contracts\SubscriptionInterface;
use App\Models\AuditLog;
use App\Models\User;
use App\Observers\AuditLogObserver;
use App\Repositories\AdelyaRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\ModuleRepository;
use App\Repositories\OrganizationRepository;
use App\Repositories\PaymentMethodRepository;
use App\Repositories\PlanRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\SubscriptionRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->app->bind(AdelyaRepositoryInterface::class, AdelyaRepository::class);
        $this->app->bind(PaymentMethodInterface::class, PaymentMethodRepository::class);
        $this->app->bind(ModuleInterface::class, ModuleRepository::class);
        $this->app->bind(OrganizationInterface::class, OrganizationRepository::class);
        $this->app->bind(ServiceInterface::class, ServiceRepository::class);
        $this->app->bind(PlanInterface::class, PlanRepository::class);
        $this->app->bind(SubscriptionInterface::class, SubscriptionRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('adelya-copy', fn (Request $request): Limit => Limit::perMinute(10)
            ->by('adelya-copy|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        Gate::define('access-super-admin', fn (User $user): bool => $user->canAccessSuperAdmin());
        Gate::define('access-organization-admin', fn (User $user): bool => $user->canAccessOrganizationAdmin());

        foreach (glob(app_path('Models/*.php')) ?: [] as $modelPath) {
            $modelClass = 'App\\Models\\'.pathinfo($modelPath, PATHINFO_FILENAME);

            if ($modelClass !== AuditLog::class && is_subclass_of($modelClass, Model::class)) {
                $modelClass::observe(AuditLogObserver::class);
            }
        }

        Permission::observe(AuditLogObserver::class);
    }
}
