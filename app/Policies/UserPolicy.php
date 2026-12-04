<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isSuperadmin();
    }

    public function toggleActive(User $user, User $target): bool
    {
        if (! $user->isSuperadmin()) {
            return false;
        }

        return (string) $user->getKey() !== (string) $target->getKey();
    }
}
