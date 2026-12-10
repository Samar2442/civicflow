<?php

namespace App\Policies;

use App\Models\Contractor;
use App\Models\User;

class ContractorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasPermission('contractor.view');
    }

    public function view(User $user, Contractor $contractor): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $contractor->user_id === (int) $user->id) {
            return true;
        }

        return (int) $user->municipality_id === (int) $contractor->municipality_id
            && $user->hasPermission('contractor.view');
    }

    public function manage(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasPermission('contractor.manage');
    }

    public function verify(User $user, Contractor $contractor): bool
    {
        if ((int) $contractor->user_id === (int) $user->id) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $contractor->municipality_id
            && $user->hasPermission('contractor.verify');
    }
}
