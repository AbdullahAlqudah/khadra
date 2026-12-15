<?php

namespace App\Shared\Enums;

enum TextDirection: string
{
    case Rtl = 'rtl';
    case Ltr = 'ltr';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}