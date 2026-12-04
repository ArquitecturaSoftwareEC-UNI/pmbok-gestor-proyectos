<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use App\Policies\PhaseDeliverableTemplatePolicy;
use App\Policies\ProjectPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(PhaseDeliverableTemplate::class, PhaseDeliverableTemplatePolicy::class);

        Gate::define('access-project', static function (User $user, ?string $projectManagerId): bool {
            if (! $user->is_active) {
                return false;
            }

            if ($user->isSuperadmin()) {
                return true;
            }

            return $projectManagerId !== null
                && (string) $user->getKey() === $projectManagerId;
        });
    }
}
