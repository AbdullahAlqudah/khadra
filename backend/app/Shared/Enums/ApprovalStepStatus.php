<?php

namespace App\Shared\Enums;

enum ApprovalStepStatus: string
{
    case Waiting = 'waiting';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case ChangesRequested = 'changes_requested';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}