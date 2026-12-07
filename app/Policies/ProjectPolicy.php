<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function viewPortfolioCmi(User $user): bool
    {
        return (bool) $user->is_active && $user->isSuperadmin();
    }

    public function view(User $user, Project $project): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $user->isSuperadmin()
            || (string) $user->getKey() === (string) $project->manager_id;
    }

    public function create(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function update(User $user, Project $project): bool
    {
        return $user->isSuperadmin() && ! $project->isClosed();
    }

    public function managePhase(User $user, Project $project): bool
    {
        if (! $user->is_active || $project->isClosed()) {
            return false;
        }

        return $user->isSuperadmin()
            || (string) $user->getKey() === (string) $project->manager_id;
    }
}
