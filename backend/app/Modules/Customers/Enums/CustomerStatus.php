<?php

namespace App\Modules\Customers\Enums;

enum CustomerStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}