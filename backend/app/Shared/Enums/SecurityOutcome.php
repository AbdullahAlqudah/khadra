<?php

namespace App\Shared\Enums;

enum SecurityOutcome: string
{
    case Success = 'success';
    case Failed = 'failed';
    case Blocked = 'blocked';
    case Denied = 'denied';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}