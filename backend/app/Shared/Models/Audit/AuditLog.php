<?php

namespace App\Shared\Models\Audit;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends BaseModel
{
    use HasPublicId;

    protected $table = 'audit_logs';

    public $timestamps = false;

    protected $hidden = [
        'old_values',
        'new_values',
        'metadata',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function actor(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'actor_user_id'
        )->withTrashed();
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(
            Organization::class
        )->withTrashed();
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForModule(
        Builder $query,
        string $module
    ): Builder {
        return $query->where('module', $module);
    }

    public function scopeForAction(
        Builder $query,
        string $action
    ): Builder {
        return $query->where('action', $action);
    }

    public function scopeForActor(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where(
            'actor_user_id',
            $userId
        );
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

    public function scopeForSubject(
        Builder $query,
        string $subjectType,
        int $subjectId
    ): Builder {
        return $query
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId);
    }

    public function scopeForRequest(
        Builder $query,
        string $requestId
    ): Builder {
        return $query->where(
            'request_id',
            $requestId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Action Helpers
    |--------------------------------------------------------------------------
    */

    public function isCreation(): bool
    {
        return $this->action === 'created';
    }

    public function isUpdate(): bool
    {
        return $this->action === 'updated';
    }

    public function isDeletion(): bool
    {
        return $this->action === 'deleted';
    }

    public function isRestoration(): bool
    {
        return $this->action === 'restored';
    }

    public function isApproval(): bool
    {
        return $this->action === 'approved';
    }

    public function isRejection(): bool
    {
        return $this->action === 'rejected';
    }

    /*
    |--------------------------------------------------------------------------
    | Audit Helpers
    |--------------------------------------------------------------------------
    */

    public function hasActor(): bool
    {
        return $this->actor_user_id !== null;
    }

    public function hasOrganization(): bool
    {
        return $this->organization_id !== null;
    }

    public function hasSubject(): bool
    {
        return is_string($this->subject_type)
            && trim($this->subject_type) !== ''
            && $this->subject_id !== null
            && $this->subject_id > 0;
    }

    public function hasValidSubjectReference(): bool
    {
        return (
            $this->subject_type === null
            && $this->subject_id === null
        ) || $this->hasSubject();
    }

    public function hasOldValues(): bool
    {
        return !empty($this->old_values);
    }

    public function hasNewValues(): bool
    {
        return !empty($this->new_values);
    }

    public function hasMetadata(): bool
    {
        return !empty($this->metadata);
    }

    public function hasRequestId(): bool
    {
        return is_string($this->request_id)
            && trim($this->request_id) !== '';
    }

    public function getChangedFieldsAttribute(): array
    {
        $oldValues = $this->old_values ?? [];
        $newValues = $this->new_values ?? [];

        $keys = array_unique(
            array_merge(
                array_keys($oldValues),
                array_keys($newValues)
            )
        );

        return array_values(
            array_filter(
                $keys,
                function ($key) use ($oldValues, $newValues) {
                    return !array_key_exists($key, $oldValues)
                        || !array_key_exists($key, $newValues)
                        || $oldValues[$key] !== $newValues[$key];
                }
            )
        );
    }

    public function hasAuditedChanges(): bool
    {
        return !empty($this->changed_fields);
    }

    public function hasValidRecord(): bool
    {
        return is_string($this->module)
            && trim($this->module) !== ''
            && is_string($this->action)
            && trim($this->action) !== ''
            && $this->hasValidSubjectReference()
            && $this->created_at !== null
            && $this->created_at->lte(now());
    }
}
