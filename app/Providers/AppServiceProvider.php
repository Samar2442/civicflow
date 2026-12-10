<?php

namespace App\Providers;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Incident;
use App\Models\Municipality;
use App\Models\User;
use App\Policies\AssetPolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\DepartmentPolicy;
use App\Policies\IncidentPolicy;
use App\Policies\MunicipalityPolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Municipality::class, MunicipalityPolicy::class);
        Gate::policy(Department::class, DepartmentPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(Asset::class, AssetPolicy::class);
        Gate::policy(Incident::class, IncidentPolicy::class);

        Gate::before(function (User $user, string $ability, array $arguments = []) {
            if ($ability === 'manageRoles' && isset($arguments[0]) && $arguments[0] instanceof User && $arguments[0]->id === $user->id) {
                return false;
            }

            if ($user->isSuperAdmin() && ! in_array($ability, ['create', 'update', 'delete'], true)) {
                return true;
            }

            return null;
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(10)->by($request->input('email') . '|' . $request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
