<?php

namespace App\Shared\Models\Approvals;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Shared\Models\BaseModel;
use App\Shared\Models\Reference\Currency;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ApprovalRequest extends BaseModel
{
    use HasPublicId;

    protected $table = 'approval_requests';

    protected $hidden = [
        'subject_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:3',
            'subject_snapshot' => 'array',
            'submitted_at' => 'datetime',
            'resolved_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function workflowVersion(): BelongsTo
    {
        return $this->belongsTo(
            ApprovalWorkflowVersion::class,
            'approval_workflow_version_id'
        );
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'requested_by_user_id'
        );
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(
            Organization::class
        );
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function steps(): HasMany
    {
        return $this->hasMany(
            ApprovalRequestStep::class
        );
    }

    public function orderedSteps(): HasMany
    {
        return $this->steps()
            ->orderBy('step_order');
    }

    public function approvedSteps(): HasMany
    {
        return $this->steps()
            ->where('status', 'approved');
    }

    public function pendingSteps(): HasMany
    {
        return $this->steps()
            ->where('status', 'pending');
    }

    public function currentStep(): HasOne
    {
        return $this->hasOne(
            ApprovalRequestStep::class
        )->ofMany(
            [
                'step_order' => 'min',
                'id' => 'min',
            ],
            function ($query) {
                $query->where('status', 'pending');
            }
        );
    }

    public function scopePending(
        Builder $query
    ): Builder {
        return $query->where('status', 'pending');
    }

    public function scopeApproved(
        Builder $query
    ): Builder {
        return $query->where('status', 'approved');
    }

    public function scopeForOrganization(
        Builder $query,
        int $organizationId
    ): Builder {
        return $query->where(
            'organization_id',
            $organizationId
        );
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

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function requiresChanges(): bool
    {
        return $this->status === 'changes_requested';
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired'
            || (
                $this->expires_at !== null
                && $this->expires_at->lte(now())
            );
    }

    public function isResolved(): bool
    {
        return $this->resolved_at !== null
            && in_array(
                $this->status,
                [
                    'approved',
                    'rejected',
                    'cancelled',
                    'expired',
                    'changes_requested',
                ],
                true
            );
    }

    public function hasValidAmount(): bool
    {
        if (
            $this->amount === null
            && $this->currency_id === null
        ) {
            return true;
        }

        return $this->amount !== null
            && $this->currency_id !== null
            && preg_match(
                '/^\d+(\.\d{1,3})?$/D',
                (string) $this->amount
            ) === 1;
    }

    public function hasValidSubjectReference(): bool
    {
        return is_string($this->subject_type)
            && trim($this->subject_type) !== ''
            && $this->subject_id !== null
            && $this->subject_id > 0;
    }

    public function hasSteps(): bool
    {
        return $this->steps()->exists();
    }

    public function allStepsApproved(): bool
    {
        return $this->hasSteps()
            && !$this->steps()
                ->where('status', '!=', 'approved')
                ->exists();
    }

    public function canBeProcessed(): bool
    {
        return $this->isPending()
            && !$this->isExpired()
            && $this->submitted_at !== null
            && $this->submitted_at->lte(now())
            && $this->resolved_at === null
            && $this->hasValidAmount()
            && $this->hasValidSubjectReference()
            && $this->currentStep()->exists();
    }
}