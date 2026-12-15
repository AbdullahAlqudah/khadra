<?php

namespace App\Modules\Workforce\Enums;

enum EmployeeStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Terminated = 'terminated';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}