<?php

namespace App\Shared\Enums;

enum ApprovalRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case ChangesRequested = 'changes_requested';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}