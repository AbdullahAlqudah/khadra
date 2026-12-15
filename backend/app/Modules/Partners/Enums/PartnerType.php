<?php

namespace App\Modules\Partners\Enums;

enum PartnerType: string
{
    case Individual = 'individual';
    case Organization = 'organization';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}