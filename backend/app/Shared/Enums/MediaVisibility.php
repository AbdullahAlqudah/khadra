<?php

namespace App\Shared\Enums;

enum MediaVisibility: string
{
    case Public = 'public';
    case Private = 'private';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}