<?php

namespace App\Shared\Models\Approvals;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class ApprovalWorkflowStep extends BaseModel
{
    protected $table = 'approval_workflow_steps';

    protected function casts(): array
    {
        return [
            'step_order' => 'integer',
            'required_approvals' => 'integer',
            'timeout_hours' => 'integer',
            'conditions' => 'array',
        ];
    }

    public function workflowVersion(): BelongsTo
    {
        return $this->belongsTo(
            ApprovalWorkflowVersion::class,
            'approval_workflow_version_id'
        );
    }

    public function requiredRole(): BelongsTo
    {
        return $this->belongsTo(
            Role::class,
            'required_role_id'
        );
    }

    public function requiredPermission(): BelongsTo
    {
        return $this->belongsTo(
            Permission::class,
            'required_permission_id'
        );
    }

    public function requestSteps(): HasMany
    {
        return $this->hasMany(
            ApprovalRequestStep::class
        );
    }

    public function requiresRole(): bool
    {
        return $this->required_role_id !== null;
    }

    public function requiresPermission(): bool
    {
        return $this->required_permission_id !== null;
    }

    public function hasAuthorizationRequirement(): bool
    {
        return $this->requiresRole()
            || $this->requiresPermission();
    }

    public function requiresMultipleApprovals(): bool
    {
        return $this->required_approvals > 1;
    }

    public function hasTimeout(): bool
    {
        return $this->timeout_hours !== null
            && $this->timeout_hours > 0;
    }

    public function hasConditions(): bool
    {
        return !empty($this->conditions);
    }

    public function hasValidConfiguration(): bool
    {
        return $this->step_order > 0
            && $this->required_approvals > 0
            && $this->hasAuthorizationRequirement()
            && (
                $this->timeout_hours === null
                || $this->timeout_hours > 0
            );
    }
}