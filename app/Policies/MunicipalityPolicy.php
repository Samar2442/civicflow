<?php

namespace App\Policies;

use App\Models\Municipality;
use App\Models\User;

class MunicipalityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, Municipality $municipality): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $municipality->id
            && $user->hasPermission('municipality.view');
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Municipality $municipality): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, Municipality $municipality): bool
    {
        return $user->isSuperAdmin();
    }
}
