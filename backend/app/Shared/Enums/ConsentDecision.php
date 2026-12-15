<?php

namespace App\Shared\Enums;

enum ConsentDecision: string
{
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Withdrawn = 'withdrawn';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}