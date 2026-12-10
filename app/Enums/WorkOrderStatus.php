<?php

namespace App\Enums;

enum WorkOrderStatus: string
{
    case DRAFT = 'draft';
    case PENDING_APPROVAL = 'pending_approval';
    case APPROVED = 'approved';
    case AWAITING_ASSIGNMENT = 'awaiting_assignment';
    case ASSIGNED = 'assigned';
    case ACCEPTED_BY_CONTRACTOR = 'accepted_by_contractor';
    case IN_PROGRESS = 'in_progress';
    case ON_HOLD = 'on_hold';
    case WORK_SUBMITTED = 'work_submitted';
    case UNDER_VERIFICATION = 'under_verification';
    case REWORK_REQUIRED = 'rework_required';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::PENDING_APPROVAL => 'Pending Approval',
            self::APPROVED => 'Approved',
            self::AWAITING_ASSIGNMENT => 'Awaiting Assignment',
            self::ASSIGNED => 'Assigned',
            self::ACCEPTED_BY_CONTRACTOR => 'Accepted by Contractor',
            self::IN_PROGRESS => 'In Progress',
            self::ON_HOLD => 'On Hold',
            self::WORK_SUBMITTED => 'Work Submitted',
            self::UNDER_VERIFICATION => 'Under Verification',
            self::REWORK_REQUIRED => 'Rework Required',
            self::COMPLETED => 'Completed',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DRAFT => 'bg-secondary',
            self::PENDING_APPROVAL, self::AWAITING_ASSIGNMENT => 'bg-info text-dark',
            self::APPROVED, self::ASSIGNED, self::ACCEPTED_BY_CONTRACTOR => 'bg-primary',
            self::IN_PROGRESS, self::WORK_SUBMITTED, self::UNDER_VERIFICATION => 'bg-warning text-dark',
            self::ON_HOLD => 'bg-dark',
            self::REWORK_REQUIRED => 'bg-orange text-white',
            self::COMPLETED => 'bg-success',
            self::CANCELLED => 'bg-danger',
        };
    }

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::DRAFT => [self::PENDING_APPROVAL, self::CANCELLED],
            self::PENDING_APPROVAL => [self::APPROVED, self::AWAITING_ASSIGNMENT, self::CANCELLED],
            self::APPROVED => [self::AWAITING_ASSIGNMENT, self::ASSIGNED, self::CANCELLED],
            self::AWAITING_ASSIGNMENT => [self::ASSIGNED, self::CANCELLED],
            self::ASSIGNED => [self::ACCEPTED_BY_CONTRACTOR, self::AWAITING_ASSIGNMENT, self::CANCELLED],
            self::ACCEPTED_BY_CONTRACTOR => [self::IN_PROGRESS, self::ON_HOLD, self::CANCELLED],
            self::IN_PROGRESS => [self::ON_HOLD, self::WORK_SUBMITTED, self::CANCELLED],
            self::ON_HOLD => [self::IN_PROGRESS, self::CANCELLED],
            self::WORK_SUBMITTED => [self::UNDER_VERIFICATION, self::COMPLETED, self::REWORK_REQUIRED],
            self::UNDER_VERIFICATION => [self::COMPLETED, self::REWORK_REQUIRED],
            self::REWORK_REQUIRED => [self::IN_PROGRESS, self::WORK_SUBMITTED, self::CANCELLED],
            self::COMPLETED, self::CANCELLED => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
