<?php

namespace App\Shared\Enums;

enum ApprovalDecisionType: string
{
    case Approved = 'approved';
    case Rejected = 'rejected';
    case ChangesRequested = 'changes_requested';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}