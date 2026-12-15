<?php

namespace App\Shared\Models\Security;

use App\Models\User;
use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityEvent extends BaseModel
{
    use HasPublicId;

    protected $table = 'security_events';

    public $timestamps = false;

    protected $hidden = [
        'ip_address',
        'user_agent',
        'metadata',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'resolved_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class
        )->withTrashed();
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'resolved_by_user_id'
        )->withTrashed();
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForEventType(
        Builder $query,
        string $eventType
    ): Builder {
        return $query->where(
            'event_type',
            $eventType
        );
    }

    public function scopeForSeverity(
        Builder $query,
        string $severity
    ): Builder {
        return $query->where(
            'severity',
            $severity
        );
    }

    public function scopeForUser(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where(
            'user_id',
            $userId
        );
    }

    public function scopeUnresolved(
        Builder $query
    ): Builder {
        return $query->whereNull('resolved_at');
    }

    public function scopeResolved(
        Builder $query
    ): Builder {
        return $query->whereNotNull('resolved_at');
    }

    public function scopeHighRisk(
        Builder $query
    ): Builder {
        return $query->whereIn(
            'severity',
            ['high', 'critical']
        );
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
    | Severity Helpers
    |--------------------------------------------------------------------------
    */

    public function isInformational(): bool
    {
        return $this->severity === 'info';
    }

    public function isLowRisk(): bool
    {
        return $this->severity === 'low';
    }

    public function isMediumRisk(): bool
    {
        return $this->severity === 'medium';
    }

    public function isHighRisk(): bool
    {
        return $this->severity === 'high';
    }

    public function isCritical(): bool
    {
        return $this->severity === 'critical';
    }

    public function requiresUrgentAttention(): bool
    {
        return $this->isUnresolved()
            && (
                $this->isHighRisk()
                || $this->isCritical()
            );
    }

    public function getSeverityLevelAttribute(): int
    {
        return match ($this->severity) {
            'info' => 1,
            'low' => 2,
            'medium' => 3,
            'high' => 4,
            'critical' => 5,
            default => 0,
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Outcome Helpers
    |--------------------------------------------------------------------------
    */

    public function isSuccessful(): bool
    {
        return $this->outcome === 'success';
    }

    public function isFailed(): bool
    {
        return $this->outcome === 'failed';
    }

    public function isBlocked(): bool
    {
        return $this->outcome === 'blocked';
    }

    public function isDenied(): bool
    {
        return $this->outcome === 'denied';
    }

    /*
    |--------------------------------------------------------------------------
    | Resolution Helpers
    |--------------------------------------------------------------------------
    */

    public function isResolved(): bool
    {
        return $this->resolved_at !== null;
    }

    public function isUnresolved(): bool
    {
        return !$this->isResolved();
    }

    public function hasResolver(): bool
    {
        return $this->resolved_by_user_id !== null;
    }

    public function hasValidResolution(): bool
    {
        if ($this->resolved_at === null) {
            return $this->resolved_by_user_id === null;
        }

        return $this->created_at !== null
            && $this->resolved_at->gte(
                $this->created_at
            )
            && $this->resolved_at->lte(now());
    }

    /*
    |--------------------------------------------------------------------------
    | Validation Helpers
    |--------------------------------------------------------------------------
    */

    public function hasValidSeverity(): bool
    {
        return in_array(
            $this->severity,
            [
                'info',
                'low',
                'medium',
                'high',
                'critical',
            ],
            true
        );
    }

    public function hasValidOutcome(): bool
    {
        return $this->outcome === null
            || in_array(
                $this->outcome,
                [
                    'success',
                    'failed',
                    'blocked',
                    'denied',
                ],
                true
            );
    }

    public function hasValidRecord(): bool
    {
        return is_string($this->event_type)
            && trim($this->event_type) !== ''
            && $this->hasValidSeverity()
            && $this->hasValidOutcome()
            && $this->hasValidResolution()
            && $this->created_at !== null
            && $this->created_at->lte(now());
    }
}