<?php

namespace App\Enums;

enum ContractorVerificationStatus: string
{
    case PENDING_VERIFICATION = 'pending_verification';
    case VERIFIED = 'verified';
    case REJECTED = 'rejected';
    case SUSPENDED = 'suspended';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_VERIFICATION => 'Pending Verification',
            self::VERIFIED => 'Verified',
            self::REJECTED => 'Rejected',
            self::SUSPENDED => 'Suspended',
            self::EXPIRED => 'Expired',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENDING_VERIFICATION => 'bg-warning text-dark',
            self::VERIFIED => 'bg-success',
            self::REJECTED, self::SUSPENDED => 'bg-danger',
            self::EXPIRED => 'bg-secondary',
        };
    }
}
