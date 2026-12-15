<?php

namespace App\Modules\Organizations\Enums;

enum MembershipStatus: string
{
    case Invited = 'invited';
    case Active = 'active';
    case Left = 'left';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}