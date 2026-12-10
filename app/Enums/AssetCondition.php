<?php

namespace App\Enums;

enum AssetCondition: string
{
    case EXCELLENT = 'excellent';
    case GOOD = 'good';
    case FAIR = 'fair';
    case POOR = 'poor';
    case CRITICAL = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::EXCELLENT => 'Excellent',
            self::GOOD => 'Good',
            self::FAIR => 'Fair',
            self::POOR => 'Poor',
            self::CRITICAL => 'Critical',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::EXCELLENT => 'bg-success',
            self::GOOD => 'bg-primary',
            self::FAIR => 'bg-warning text-dark',
            self::POOR => 'bg-orange text-white',
            self::CRITICAL => 'bg-danger',
        };
    }

    public function markerColor(): string
    {
        return match ($this) {
            self::EXCELLENT => '#198754',
            self::GOOD => '#0d6efd',
            self::FAIR => '#ffc107',
            self::POOR => '#fd7e14',
            self::CRITICAL => '#dc3545',
        };
    }
}
