<?php

namespace App\Enums;

enum AssetDocumentType: string
{
    case BEFORE_PHOTO = 'before_photo';
    case AFTER_PHOTO = 'after_photo';
    case INSPECTION_PHOTO = 'inspection_photo';
    case MAINTENANCE_EVIDENCE = 'maintenance_evidence';
    case BLUEPRINT = 'blueprint';
    case WARRANTY = 'warranty';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::BEFORE_PHOTO => 'Before Photograph',
            self::AFTER_PHOTO => 'After Photograph',
            self::INSPECTION_PHOTO => 'Inspection Photograph',
            self::MAINTENANCE_EVIDENCE => 'Maintenance Evidence',
            self::BLUEPRINT => 'Engineering Blueprint',
            self::WARRANTY => 'Warranty Document',
            self::OTHER => 'Supporting Document',
        };
    }
}
