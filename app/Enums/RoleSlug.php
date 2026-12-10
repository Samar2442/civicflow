<?php

namespace App\Enums;

enum RoleSlug: string
{
    case SUPER_ADMIN = 'super_admin';
    case MUNICIPAL_ADMIN = 'municipal_admin';
    case DEPARTMENT_HEAD = 'department_head';
    case FIELD_OFFICER = 'field_officer';
    case CONTRACTOR = 'contractor';
    case CITIZEN = 'citizen';
    case AUDITOR = 'auditor';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::MUNICIPAL_ADMIN => 'Municipal Administrator',
            self::DEPARTMENT_HEAD => 'Department Head',
            self::FIELD_OFFICER => 'Field Officer',
            self::CONTRACTOR => 'Contractor',
            self::CITIZEN => 'Citizen',
            self::AUDITOR => 'Auditor',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'dashboard.super-admin',
            self::MUNICIPAL_ADMIN => 'dashboard.municipal-admin',
            self::DEPARTMENT_HEAD => 'dashboard.department-head',
            self::FIELD_OFFICER => 'dashboard.field-officer',
            self::CONTRACTOR => 'dashboard.contractor',
            self::CITIZEN => 'dashboard.citizen',
            self::AUDITOR => 'dashboard.auditor',
        };
    }

    public function requiresMfa(): bool
    {
        return in_array($this, [
            self::SUPER_ADMIN,
            self::MUNICIPAL_ADMIN,
            self::DEPARTMENT_HEAD,
            self::AUDITOR,
        ], true);
    }
}
