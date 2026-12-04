<?php

namespace App\Policies;

use App\Models\User;

class PhaseDeliverableTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function manage(User $user): bool
    {
        return $user->isSuperadmin();
    }
}
