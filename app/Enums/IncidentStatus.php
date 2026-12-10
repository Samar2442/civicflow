<?php

namespace App\Enums;

enum IncidentStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case UNDER_VALIDATION = 'under_validation';
    case DUPLICATE_REVIEW = 'duplicate_review';
    case ACCEPTED = 'accepted';
    case ASSIGNED = 'assigned';
    case INSPECTION_PENDING = 'inspection_pending';
    case WORK_ORDER_PENDING = 'work_order_pending';
    case IN_PROGRESS = 'in_progress';
    case RESOLVED = 'resolved';
    case AWAITING_CITIZEN_VERIFICATION = 'awaiting_citizen_verification';
    case REOPENED = 'reopened';
    case CLOSED = 'closed';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::SUBMITTED => 'Submitted',
            self::UNDER_VALIDATION => 'Under Validation',
            self::DUPLICATE_REVIEW => 'Duplicate Review',
            self::ACCEPTED => 'Accepted',
            self::ASSIGNED => 'Assigned',
            self::INSPECTION_PENDING => 'Inspection Pending',
            self::WORK_ORDER_PENDING => 'Work Order Pending',
            self::IN_PROGRESS => 'In Progress',
            self::RESOLVED => 'Resolved',
            self::AWAITING_CITIZEN_VERIFICATION => 'Awaiting Citizen Verification',
            self::REOPENED => 'Reopened',
            self::CLOSED => 'Closed',
            self::REJECTED => 'Rejected',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DRAFT => 'bg-secondary',
            self::SUBMITTED => 'bg-primary',
            self::UNDER_VALIDATION, self::DUPLICATE_REVIEW => 'bg-info text-dark',
            self::ACCEPTED, self::ASSIGNED => 'bg-indigo text-white',
            self::INSPECTION_PENDING, self::WORK_ORDER_PENDING, self::IN_PROGRESS => 'bg-warning text-dark',
            self::RESOLVED, self::CLOSED => 'bg-success',
            self::AWAITING_CITIZEN_VERIFICATION => 'bg-teal text-white',
            self::REOPENED => 'bg-orange text-white',
            self::REJECTED => 'bg-danger',
        };
    }

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::DRAFT => [self::SUBMITTED, self::REJECTED],
            self::SUBMITTED => [self::UNDER_VALIDATION, self::DUPLICATE_REVIEW, self::ACCEPTED, self::REJECTED],
            self::UNDER_VALIDATION => [self::DUPLICATE_REVIEW, self::ACCEPTED, self::REJECTED],
            self::DUPLICATE_REVIEW => [self::ACCEPTED, self::REJECTED, self::CLOSED],
            self::ACCEPTED => [self::ASSIGNED, self::INSPECTION_PENDING, self::REJECTED],
            self::ASSIGNED => [self::INSPECTION_PENDING, self::WORK_ORDER_PENDING, self::IN_PROGRESS, self::REJECTED],
            self::INSPECTION_PENDING => [self::WORK_ORDER_PENDING, self::IN_PROGRESS, self::RESOLVED, self::REJECTED],
            self::WORK_ORDER_PENDING => [self::IN_PROGRESS, self::RESOLVED, self::REJECTED],
            self::IN_PROGRESS => [self::RESOLVED, self::AWAITING_CITIZEN_VERIFICATION],
            self::RESOLVED => [self::AWAITING_CITIZEN_VERIFICATION, self::CLOSED, self::REOPENED],
            self::AWAITING_CITIZEN_VERIFICATION => [self::CLOSED, self::REOPENED],
            self::REOPENED => [self::UNDER_VALIDATION, self::ASSIGNED, self::INSPECTION_PENDING, self::IN_PROGRESS],
            self::CLOSED => [self::REOPENED],
            self::REJECTED => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isPending(): bool
    {
        return in_array($this, [
            self::SUBMITTED,
            self::UNDER_VALIDATION,
            self::DUPLICATE_REVIEW,
        ], true);
    }
}
