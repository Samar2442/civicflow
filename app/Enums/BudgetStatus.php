<?php

namespace App\Enums;

enum BudgetStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case UNDER_REVIEW = 'under_review';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case REVISED = 'revised';
    case CLOSED = 'closed';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DRAFT => 'bg-secondary',
            self::SUBMITTED, self::UNDER_REVIEW => 'bg-info text-dark',
            self::APPROVED => 'bg-success',
            self::REVISED => 'bg-primary',
            self::REJECTED => 'bg-danger',
            self::CLOSED => 'bg-dark',
        };
    }
}
