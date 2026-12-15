<?php

namespace App\Shared\Enums\Authorization;

enum WorkspaceType: string
{
    case Customer = 'customer';

    case Partner = 'partner';

    case Employee = 'employee';

    case Admin = 'admin';

    public function labelAr(): string
    {
        return match ($this) {
            self::Customer => 'مساحة العميل',
            self::Partner => 'مساحة الشريك',
            self::Employee => 'مساحة الموظف',
            self::Admin => 'مساحة الإدارة',
        };
    }

    public function labelEn(): string
    {
        return match ($this) {
            self::Customer => 'Customer Workspace',
            self::Partner => 'Partner Workspace',
            self::Employee => 'Employee Workspace',
            self::Admin => 'Admin Workspace',
        };
    }
}