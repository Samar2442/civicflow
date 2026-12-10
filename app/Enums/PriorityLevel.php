<?php

namespace App\Enums;

enum PriorityLevel: string
{
    case LOW = 'low';
    case MODERATE = 'moderate';
    case HIGH = 'high';
    case VERY_HIGH = 'very_high';
    case CRITICAL = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Low',
            self::MODERATE => 'Moderate',
            self::HIGH => 'High',
            self::VERY_HIGH => 'Very High',
            self::CRITICAL => 'Critical',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::LOW => 'bg-success',
            self::MODERATE => 'bg-info text-dark',
            self::HIGH => 'bg-warning text-dark',
            self::VERY_HIGH => 'bg-orange text-white',
            self::CRITICAL => 'bg-danger',
        };
    }

    public function recommendation(): string
    {
        return match ($this) {
            self::CRITICAL => 'Immediate human review and emergency escalation recommended.',
            self::VERY_HIGH => 'Urgent departmental attention required.',
            self::HIGH => 'Prioritized assignment recommended.',
            self::MODERATE => 'Standard operational queue.',
            self::LOW => 'Normal maintenance queue.',
        };
    }
}
