<?php

namespace App\Policies;

use App\Enums\RoleSlug;
use App\Models\User;
use App\Models\WorkOrder;

class WorkOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasPermission('work_order.view')
            || $user->hasPermission('work_order.view_assigned');
    }

    public function view(User $user, WorkOrder $workOrder): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $user->municipality_id !== (int) $workOrder->municipality_id) {
            return false;
        }

        if ($user->hasRole(RoleSlug::CONTRACTOR)) {
            return $workOrder->contractor && (int) $workOrder->contractor->user_id === (int) $user->id;
        }

        if ($user->hasRole(RoleSlug::CITIZEN)) {
            return false;
        }

        if ($user->hasRole(RoleSlug::DEPARTMENT_HEAD)) {
            return (int) $user->department_id === (int) $workOrder->department_id;
        }

        return $user->hasPermission('work_order.view');
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasPermission('work_order.create');
    }

    public function approve(User $user, WorkOrder $workOrder): bool
    {
        // Separation of duties: creator cannot approve their own work order.
        if ((int) $workOrder->created_by === (int) $user->id) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $workOrder->municipality_id
            && $user->hasPermission('work_order.approve');
    }

    public function assign(User $user, WorkOrder $workOrder): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $workOrder->municipality_id
            && $user->hasPermission('work_order.assign');
    }

    public function contractorAct(User $user, WorkOrder $workOrder): bool
    {
        return $workOrder->contractor
            && (int) $workOrder->contractor->user_id === (int) $user->id
            && $user->hasPermission('work_order.submit_evidence');
    }

    public function verify(User $user, WorkOrder $workOrder): bool
    {
        // Contractor can NEVER verify/approve their own work.
        if ($workOrder->contractor && (int) $workOrder->contractor->user_id === (int) $user->id) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $workOrder->municipality_id
            && $user->hasPermission('inspection.verify_work');
    }
}
