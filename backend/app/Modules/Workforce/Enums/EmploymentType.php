<?php

namespace App\Modules\Workforce\Enums;

enum EmploymentType: string
{
    case FullTime = 'full_time';
    case PartTime = 'part_time';
    case Contract = 'contract';
    case Temporary = 'temporary';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}