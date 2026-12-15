<?php

namespace App\Shared\Models\Transactions;

use App\Models\User;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class IdempotencyKey extends BaseModel
{
    protected $table = 'idempotency_keys';

    protected $guarded = ['*'];

    protected $hidden = [
        'key_hash',
        'request_hash',
        'response_body',
    ];

    protected function casts(): array
    {
        return [
            'response_status' => 'integer',
            'locked_until' => 'datetime',
            'completed_at' => 'datetime',
            'expires_at' => 'datetime',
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

    public function resource(): MorphTo
    {
        return $this->morphTo();
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForScope(
        Builder $query,
        string $scope
    ): Builder {
        return $query->where('scope', $scope);
    }

    public function scopeForUser(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where('user_id', $userId);
    }

    public function scopeProcessing(
        Builder $query
    ): Builder {
        return $query->where('status', 'processing');
    }

    public function scopeCompleted(
        Builder $query
    ): Builder {
        return $query->where('status', 'completed');
    }

    public function scopeFailed(
        Builder $query
    ): Builder {
        return $query->where('status', 'failed');
    }

    public function scopeExpired(
        Builder $query
    ): Builder {
        return $query->where(
            'expires_at',
            '<=',
            now()
        );
    }

    public function scopeUnexpired(
        Builder $query
    ): Builder {
        return $query->where(
            'expires_at',
            '>',
            now()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->lte(now());
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null
            && $this->locked_until->gt(now());
    }

    /*
    |--------------------------------------------------------------------------
    | Hash Helpers
    |--------------------------------------------------------------------------
    */

    protected function isValidHash(
        mixed $hash
    ): bool {
        return is_string($hash)
            && preg_match(
                '/^[a-f0-9]{64}$/D',
                $hash
            ) === 1;
    }

    public function hasValidHashes(): bool
    {
        return $this->isValidHash($this->key_hash)
            && $this->isValidHash($this->request_hash);
    }

    public function matchesRequestHash(
        string $requestHash
    ): bool {
        return $this->isValidHash($requestHash)
            && $this->isValidHash($this->request_hash)
            && hash_equals(
                $this->request_hash,
                $requestHash
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Resource & Response Helpers
    |--------------------------------------------------------------------------
    */

    public function hasValidResourceReference(): bool
    {
        if (
            $this->resource_type === null
            && $this->resource_id === null
        ) {
            return true;
        }

        return is_string($this->resource_type)
            && trim($this->resource_type) !== ''
            && $this->resource_id !== null
            && $this->resource_id > 0;
    }

    public function hasValidResponseStatus(): bool
    {
        return $this->response_status === null
            || (
                $this->response_status >= 100
                && $this->response_status <= 599
            );
    }

    public function hasStoredResponse(): bool
    {
        return $this->response_status !== null
            && $this->hasValidResponseStatus();
    }

    public function canReplayResponse(
        string $requestHash
    ): bool {
        return $this->isCompleted()
            && $this->expires_at !== null
            && !$this->isExpired()
            && $this->completed_at !== null
            && $this->completed_at->lte(now())
            && $this->hasStoredResponse()
            && $this->matchesRequestHash($requestHash);
    }

    public function hasValidRecord(): bool
    {
        return is_string($this->scope)
            && trim($this->scope) !== ''
            && $this->hasValidHashes()
            && $this->hasValidResourceReference()
            && $this->hasValidResponseStatus()
            && $this->expires_at !== null
            && in_array(
                $this->status,
                ['processing', 'completed', 'failed'],
                true
            )
            && (
                !$this->isCompleted()
                || (
                    $this->completed_at !== null
                    && $this->hasStoredResponse()
                )
            );
    }
}