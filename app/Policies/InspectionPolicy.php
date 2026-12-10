<?php

namespace App\Policies;

use App\Enums\RoleSlug;
use App\Models\Inspection;
use App\Models\User;

class InspectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasPermission('inspection.create')
            || $user->hasPermission('inspection.review')
            || $user->hasPermission('incident.view');
    }

    public function view(User $user, Inspection $inspection): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $user->municipality_id !== (int) $inspection->municipality_id) {
            return false;
        }

        if ($user->hasRole(RoleSlug::CITIZEN) || $user->hasRole(RoleSlug::CONTRACTOR)) {
            return false;
        }

        if ($user->hasRole(RoleSlug::DEPARTMENT_HEAD) && $inspection->department_id) {
            return (int) $user->department_id === (int) $inspection->department_id;
        }

        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasPermission('inspection.create')
            || $user->hasPermission('incident.validate');
    }

    public function submit(User $user, Inspection $inspection): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $user->municipality_id !== (int) $inspection->municipality_id) {
            return false;
        }

        return (int) $inspection->inspector_id === (int) $user->id
            || $user->hasPermission('inspection.create');
    }

    public function review(User $user, Inspection $inspection): bool
    {
        if ($user->isSuperAdmin()) {
            return (int) $inspection->inspector_id !== (int) $user->id;
        }

        if ((int) $user->municipality_id !== (int) $inspection->municipality_id) {
            return false;
        }

        // Separation of duties: an inspector cannot approve/review their own inspection.
        if ((int) $inspection->inspector_id === (int) $user->id) {
            return false;
        }

        return $user->hasPermission('inspection.review');
    }
}
