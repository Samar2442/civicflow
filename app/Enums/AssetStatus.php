<?php

namespace App\Enums;

enum AssetStatus: string
{
    case PLANNED = 'planned';
    case UNDER_CONSTRUCTION = 'under_construction';
    case OPERATIONAL = 'operational';
    case UNDER_MAINTENANCE = 'under_maintenance';
    case TEMPORARILY_UNAVAILABLE = 'temporarily_unavailable';
    case RETIRED = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::PLANNED => 'Planned',
            self::UNDER_CONSTRUCTION => 'Under Construction',
            self::OPERATIONAL => 'Operational',
            self::UNDER_MAINTENANCE => 'Under Maintenance',
            self::TEMPORARILY_UNAVAILABLE => 'Temporarily Unavailable',
            self::RETIRED => 'Retired',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PLANNED => 'bg-secondary',
            self::UNDER_CONSTRUCTION => 'bg-info text-dark',
            self::OPERATIONAL => 'bg-success',
            self::UNDER_MAINTENANCE => 'bg-warning text-dark',
            self::TEMPORARILY_UNAVAILABLE => 'bg-danger',
            self::RETIRED => 'bg-dark',
        };
    }
}
