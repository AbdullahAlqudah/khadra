<?php

namespace App\Shared\Models\Transactions;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class OutboxEvent extends BaseModel
{
    use HasUlids;

    protected $table = 'outbox_events';

    protected $guarded = ['*'];

    protected $hidden = [
        'payload',
        'headers',
        'lock_token',
        'last_error',
    ];

    public function uniqueIds(): array
    {
        return ['event_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'event_id';
    }

    protected function casts(): array
    {
        return [
            'event_version' => 'integer',
            'payload' => 'array',
            'headers' => 'array',
            'attempts' => 'integer',
            'occurred_at' => 'datetime',
            'available_at' => 'datetime',
            'locked_until' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function aggregate(): MorphTo
    {
        return $this->morphTo();
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePending(
        Builder $query
    ): Builder {
        return $query->where('status', 'pending');
    }

    public function scopeProcessing(
        Builder $query
    ): Builder {
        return $query->where('status', 'processing');
    }

    public function scopePublished(
        Builder $query
    ): Builder {
        return $query
            ->where('status', 'published')
            ->whereNotNull('published_at');
    }

    public function scopeFailed(
        Builder $query
    ): Builder {
        return $query->where('status', 'failed');
    }

    public function scopeForEventType(
        Builder $query,
        string $eventType
    ): Builder {
        return $query->where(
            'event_type',
            $eventType
        );
    }

    public function scopeForAggregate(
        Builder $query,
        string $aggregateType,
        int $aggregateId
    ): Builder {
        return $query
            ->where('aggregate_type', $aggregateType)
            ->where('aggregate_id', $aggregateId);
    }

    public function scopeAvailable(
        Builder $query
    ): Builder {
        return $query
            ->where('status', 'pending')
            ->whereNull('published_at')
            ->where('available_at', '<=', now())
            ->where(function (Builder $query) {
                $query->whereNull('locked_until')
                    ->orWhere(
                        'locked_until',
                        '<=',
                        now()
                    );
            });
    }

    /*
    |--------------------------------------------------------------------------
    | Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null;
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /*
    |--------------------------------------------------------------------------
    | Locking Helpers
    |--------------------------------------------------------------------------
    */

    public function isLocked(): bool
    {
        return $this->locked_until !== null
            && $this->locked_until->gt(now());
    }

    public function hasLockToken(): bool
    {
        return is_string($this->lock_token)
            && trim($this->lock_token) !== '';
    }

    public function matchesLockToken(
        string $token
    ): bool {
        return $this->hasLockToken()
            && hash_equals(
                $this->lock_token,
                $token
            );
    }

    public function hasExpiredProcessingLock(): bool
    {
        return $this->isProcessing()
            && $this->locked_until !== null
            && $this->locked_until->lte(now());
    }

    /*
    |--------------------------------------------------------------------------
    | Event Helpers
    |--------------------------------------------------------------------------
    */

    public function hasValidAggregateReference(): bool
    {
        return is_string($this->aggregate_type)
            && trim($this->aggregate_type) !== ''
            && $this->aggregate_id !== null
            && $this->aggregate_id > 0;
    }

    public function hasValidPayload(): bool
    {
        return is_array($this->payload);
    }

    public function hasValidEventVersion(): bool
    {
        return $this->event_version !== null
            && $this->event_version >= 1;
    }

    public function hasValidEventDates(): bool
    {
        return $this->occurred_at !== null
            && $this->available_at !== null
            && $this->occurred_at->lte(now())
            && $this->available_at->gte(
                $this->occurred_at
            )
            && (
                $this->published_at === null
                || (
                    $this->published_at->gte(
                        $this->occurred_at
                    )
                    && $this->published_at->lte(now())
                )
            );
    }

    public function hasReachedAttemptLimit(
        int $maximumAttempts
    ): bool {
        if ($maximumAttempts < 1) {
            throw new \InvalidArgumentException(
                'Maximum attempts must be positive.'
            );
        }

        return $this->attempts >= $maximumAttempts;
    }

    public function hasValidRecord(): bool
    {
        return is_string($this->event_type)
            && trim($this->event_type) !== ''
            && $this->hasValidAggregateReference()
            && $this->hasValidPayload()
            && $this->hasValidEventVersion()
            && $this->hasValidEventDates()
            && $this->attempts !== null
            && $this->attempts >= 0
            && in_array(
                $this->status,
                ['pending', 'processing', 'published', 'failed'],
                true
            )
            && (
                ($this->status === 'published')
                === ($this->published_at !== null)
            );
    }

    public function canBePublished(
        int $maximumAttempts
    ): bool {
        return $this->isPending()
            && !$this->isLocked()
            && $this->published_at === null
            && $this->available_at !== null
            && $this->available_at->lte(now())
            && !$this->hasReachedAttemptLimit(
                $maximumAttempts
            )
            && $this->hasValidRecord();
    }
}