<?php

namespace App\Shared\Models\Approvals;

use App\Models\User;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalDecision extends BaseModel
{
    protected $table = 'approval_decisions';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
        ];
    }

    public function requestStep(): BelongsTo
    {
        return $this->belongsTo(
            ApprovalRequestStep::class,
            'approval_request_step_id'
        );
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'decided_by_user_id'
        );
    }

    public function isApproved(): bool
    {
        return $this->decision === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->decision === 'rejected';
    }

    public function requiresChanges(): bool
    {
        return $this->decision === 'changes_requested';
    }

    public function hasValidDecision(): bool
    {
        return in_array(
            $this->decision,
            [
                'approved',
                'rejected',
                'changes_requested',
            ],
            true
        );
    }

    public function hasNotes(): bool
    {
        return is_string($this->notes)
            && trim($this->notes) !== '';
    }

    public function isSelfApproval(): bool
    {
        $requesterId = $this->requestStep
            ?->approvalRequest
            ?->requested_by_user_id;

        return $this->isApproved()
            && $requesterId !== null
            && $this->decided_by_user_id !== null
            && (string) $requesterId
                === (string) $this->decided_by_user_id;
    }

    public function violatesSelfApprovalRule(): bool
    {
        if (!$this->isSelfApproval()) {
            return false;
        }

        $version = $this->requestStep
            ?->approvalRequest
            ?->workflowVersion;

        return !($version?->allowsSelfApproval() ?? false);
    }

    public function hasValidRecord(): bool
    {
        return $this->approval_request_step_id !== null
            && $this->decided_by_user_id !== null
            && $this->hasValidDecision()
            && $this->decided_at !== null
            && $this->decided_at->lte(now())
            && !$this->violatesSelfApprovalRule();
    }
}