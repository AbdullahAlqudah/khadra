<?php

namespace App\Shared\Models\Approvals;

use App\Models\User;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalWorkflowVersion extends BaseModel
{
    protected $table = 'approval_workflow_versions';

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'conditions' => 'array',
            'allow_self_approval' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(
            ApprovalWorkflow::class,
            'approval_workflow_id'
        );
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'published_by_user_id'
        );
    }

    public function steps(): HasMany
    {
        return $this->hasMany(
            ApprovalWorkflowStep::class,
            'approval_workflow_version_id'
        );
    }

    public function orderedSteps(): HasMany
    {
        return $this->steps()
            ->orderBy('step_order');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(
            ApprovalRequest::class,
            'approval_workflow_version_id'
        );
    }

    public function pendingRequests(): HasMany
    {
        return $this->requests()
            ->where('status', 'pending');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function isArchived(): bool
    {
        return $this->status === 'archived';
    }

    public function allowsSelfApproval(): bool
    {
        return (bool) $this->allow_self_approval;
    }

    public function hasSteps(): bool
    {
        return $this->steps()->exists();
    }

    public function hasConditions(): bool
    {
        return !empty($this->conditions);
    }

    public function isOperational(): bool
    {
        return $this->isPublished()
            && $this->hasSteps()
            && ($this->workflow?->isActive() ?? false);
    }
}