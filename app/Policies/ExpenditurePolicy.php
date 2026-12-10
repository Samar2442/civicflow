<?php

namespace App\Policies;

use App\Enums\RoleSlug;
use App\Models\Expenditure;
use App\Models\User;

class ExpenditurePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasPermission('finance.view');
    }

    public function view(User $user, Expenditure $expenditure): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $user->municipality_id !== (int) $expenditure->municipality_id) {
            return false;
        }

        return $user->hasPermission('finance.view');
    }

    public function create(User $user): bool
    {
        if ($user->hasRole(RoleSlug::AUDITOR)) {
            return false;
        }

        return $user->isSuperAdmin() || $user->hasPermission('finance.create_expenditure');
    }

    public function approve(User $user, Expenditure $expenditure): bool
    {
        if ($user->hasRole(RoleSlug::AUDITOR) || $user->hasRole(RoleSlug::FIELD_OFFICER) || $user->hasRole(RoleSlug::CONTRACTOR)) {
            return false;
        }

        if ((int) $expenditure->submitted_by === (int) $user->id) {
            return false;
        }

        if ($expenditure->contractor && (int) $expenditure->contractor->user_id === (int) $user->id) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $expenditure->municipality_id
            && $user->hasPermission('finance.approve');
    }
}
