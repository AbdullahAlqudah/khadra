<?php

namespace App\Shared\Enums\Approvals;

enum ApprovalStepStatus: string
{
    case Waiting = 'waiting';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case ChangesRequested = 'changes_requested';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
}