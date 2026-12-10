<?php

namespace App\Policies;

use App\Enums\RoleSlug;
use App\Models\Budget;
use App\Models\User;

class BudgetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasPermission('finance.view');
    }

    public function view(User $user, Budget $budget): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $user->municipality_id !== (int) $budget->municipality_id) {
            return false;
        }

        return $user->hasPermission('finance.view');
    }

    public function manage(User $user): bool
    {
        if ($user->hasRole(RoleSlug::AUDITOR)) {
            return false;
        }

        return $user->isSuperAdmin() || $user->hasPermission('budget.manage');
    }

    public function approve(User $user, Budget $budget): bool
    {
        if ($user->hasRole(RoleSlug::AUDITOR) || $user->hasRole(RoleSlug::FIELD_OFFICER) || $user->hasRole(RoleSlug::CONTRACTOR)) {
            return false;
        }

        if ((int) $budget->created_by === (int) $user->id) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $budget->municipality_id
            && $user->hasPermission('budget.approve');
    }
}
