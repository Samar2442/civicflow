<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case UNDER_REVIEW = 'under_review';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case SCHEDULED = 'scheduled';
    case PAID = 'paid';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DRAFT => 'bg-secondary',
            self::SUBMITTED, self::UNDER_REVIEW => 'bg-info text-dark',
            self::APPROVED, self::SCHEDULED => 'bg-primary',
            self::PAID => 'bg-success',
            self::REJECTED, self::CANCELLED => 'bg-danger',
        };
    }
}
