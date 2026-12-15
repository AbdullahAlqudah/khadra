<?php

namespace App\Shared\Models\Approvals;

use App\Models\User;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalRequestStep extends BaseModel
{
    protected $table = 'approval_request_steps';

    protected function casts(): array
    {
        return [
            'step_order' => 'integer',
            'required_approvals' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'due_at' => 'datetime',
        ];
    }

    public function approvalRequest(): BelongsTo
    {
        return $this->belongsTo(
            ApprovalRequest::class
        );
    }

    public function workflowStep(): BelongsTo
    {
        return $this->belongsTo(
            ApprovalWorkflowStep::class,
            'approval_workflow_step_id'
        );
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'assigned_to_user_id'
        );
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(
            ApprovalDecision::class,
            'approval_request_step_id'
        );
    }

    public function approvedDecisions(): HasMany
    {
        return $this->decisions()
            ->where('decision', 'approved');
    }

    public function rejectedDecisions(): HasMany
    {
        return $this->decisions()
            ->where('decision', 'rejected');
    }

    public function changeRequests(): HasMany
    {
        return $this->decisions()
            ->where('decision', 'changes_requested');
    }

    public function isWaiting(): bool
    {
        return $this->status === 'waiting';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function requiresChanges(): bool
    {
        return $this->status === 'changes_requested';
    }

    public function isOverdue(): bool
    {
        return $this->isPending()
            && $this->due_at !== null
            && $this->due_at->lte(now());
    }

    public function hasStarted(): bool
    {
        return $this->started_at !== null
            && $this->started_at->lte(now());
    }

    public function hasMatchingWorkflowVersion(): bool
    {
        $request = $this->approvalRequest;
        $step = $this->workflowStep;

        return $request !== null
            && $step !== null
            && (string) $request->approval_workflow_version_id
                === (string) $step->approval_workflow_version_id
            && $this->step_order === $step->step_order;
    }

    public function getApprovalCountAttribute(): int
    {
        return $this->approvedDecisions()
            ->distinct()
            ->count('decided_by_user_id');
    }

    public function getRemainingApprovalsAttribute(): int
    {
        return max(
            0,
            $this->required_approvals
                - $this->approval_count
        );
    }

    public function hasEnoughApprovals(): bool
    {
        return $this->required_approvals > 0
            && $this->approval_count
                >= $this->required_approvals;
    }

    public function hasBlockingDecisions(): bool
    {
        return $this->rejectedDecisions()->exists()
            || $this->changeRequests()->exists();
    }

    public function canBeCompleted(): bool
    {
        return $this->isPending()
            && $this->hasStarted()
            && !$this->isOverdue()
            && $this->completed_at === null
            && $this->hasMatchingWorkflowVersion()
            && $this->hasEnoughApprovals()
            && !$this->hasBlockingDecisions()
            && (
                $this->approvalRequest?->canBeProcessed()
                ?? false
            );
    }
}