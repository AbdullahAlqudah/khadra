<?php

namespace App\Modules\Workforce\Enums;

enum TeamRole: string
{
    case Leader = 'leader';
    case Supervisor = 'supervisor';
    case Member = 'member';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}