<?php

namespace App\Modules\Organizations\Enums;

enum MembershipRole: string
{
    case OWNER = 'owner';

    case MANAGER = 'manager';

    case MEMBER = 'member';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}