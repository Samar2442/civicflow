<?php

namespace App\Policies;

use App\Enums\RoleSlug;
use App\Models\Department;
use App\Models\User;

class DepartmentPolicy
{
    public function view(User $user, Department $department): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $user->municipality_id !== (int) $department->municipality_id) {
            return false;
        }

        if ($user->hasRole(RoleSlug::DEPARTMENT_HEAD) && (int) $user->department_id !== (int) $department->id) {
            return false;
        }

        return $user->hasPermission('department.view');
    }

    public function manage(User $user, Department $department): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $department->municipality_id
            && $user->hasPermission('municipality.manage_departments');
    }
}
