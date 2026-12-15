<?php

namespace App\Modules\Partners\Enums;

enum ActivityCode: string
{
    case Supplier = 'supplier';
    case Nursery = 'nursery';
    case ServiceProvider = 'service_provider';
    case MarketplaceSeller = 'marketplace_seller';
    case AgriculturalExpert = 'agricultural_expert';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}