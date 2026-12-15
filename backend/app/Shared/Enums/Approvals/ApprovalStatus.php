<?php

namespace App\Shared\Enums\Approvals;

enum ApprovalStatus: string
{
    case Pending = 'pending';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case ChangesRequested = 'changes_requested';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function isFinal(): bool
    {
        return in_array($this, [
            self::Approved,
            self::Rejected,
            self::ChangesRequested,
            self::Cancelled,
            self::Expired,
        ], true);
    }

    public function isOpen(): bool
    {
        return !$this->isFinal();
    }
}