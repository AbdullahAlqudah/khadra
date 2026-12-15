<?php

namespace App\Shared\Enums;

enum OwnershipType: string
{
    case Individual = 'individual';
    case Organization = 'organization';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}