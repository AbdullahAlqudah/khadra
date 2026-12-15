<?php

namespace App\Modules\Identity\Verification\Enums;

enum VerificationTargetType: string
{
    case USER = 'user';
    case ORGANIZATION = 'organization';
    case PARTNER = 'partner';
    case PARTNER_ACTIVITY = 'partner_activity';

    public function foreignKey(): string
    {
        return match ($this) {
            self::USER => 'user_id',
            self::ORGANIZATION => 'organization_id',
            self::PARTNER => 'partner_id',
            self::PARTNER_ACTIVITY => 'partner_activity_id',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}