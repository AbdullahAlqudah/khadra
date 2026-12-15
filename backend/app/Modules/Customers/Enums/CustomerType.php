<?php

namespace App\Modules\Customers\Enums;

enum CustomerType: string
{
    case Individual = 'individual';
    case Organization = 'organization';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}