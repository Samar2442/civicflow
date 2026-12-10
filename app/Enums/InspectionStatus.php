<?php

namespace App\Enums;

enum InspectionStatus: string
{
    case SCHEDULED = 'scheduled';
    case ASSIGNED = 'assigned';
    case IN_PROGRESS = 'in_progress';
    case COMPLETED = 'completed';
    case AWAITING_REVIEW = 'awaiting_review';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case REINSPECTION_REQUIRED = 'reinspection_required';

    public function label(): string
    {
        return match ($this) {
            self::SCHEDULED => 'Scheduled',
            self::ASSIGNED => 'Assigned',
            self::IN_PROGRESS => 'In Progress',
            self::COMPLETED => 'Completed',
            self::AWAITING_REVIEW => 'Awaiting Review',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Rejected',
            self::REINSPECTION_REQUIRED => 'Reinspection Required',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::SCHEDULED, self::ASSIGNED => 'bg-info text-dark',
            self::IN_PROGRESS, self::AWAITING_REVIEW => 'bg-warning text-dark',
            self::COMPLETED => 'bg-primary',
            self::APPROVED => 'bg-success',
            self::REJECTED => 'bg-danger',
            self::REINSPECTION_REQUIRED => 'bg-orange text-white',
        };
    }

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::SCHEDULED => [self::ASSIGNED, self::IN_PROGRESS, self::REJECTED],
            self::ASSIGNED => [self::IN_PROGRESS, self::COMPLETED, self::AWAITING_REVIEW],
            self::IN_PROGRESS => [self::COMPLETED, self::AWAITING_REVIEW],
            self::COMPLETED => [self::AWAITING_REVIEW, self::APPROVED, self::REJECTED, self::REINSPECTION_REQUIRED],
            self::AWAITING_REVIEW => [self::APPROVED, self::REJECTED, self::REINSPECTION_REQUIRED],
            self::REINSPECTION_REQUIRED => [self::ASSIGNED, self::IN_PROGRESS, self::AWAITING_REVIEW],
            self::APPROVED, self::REJECTED => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
