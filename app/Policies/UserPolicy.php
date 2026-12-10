<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function view(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return true;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $target->municipality_id
            && $user->hasPermission('municipality.manage_users');
    }

    public function manageRoles(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $target->municipality_id
            && $user->hasPermission('role.assign');
    }
}
