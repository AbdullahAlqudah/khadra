<?php

namespace App\Modules\Identity\Models;

use App\Models\User;
use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Role;

class AuthorizationScope extends BaseModel
{
    use HasPublicId;

    protected $table = 'authorization_scopes';

    protected function casts(): array
    {
        return [
            'resource_id' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'granted_by_user_id'
        );
    }

    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'revoked_by_user_id'
        );
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->lessThanOrEqualTo(now());
    }

    public function hasStarted(): bool
    {
        return $this->starts_at === null
            || $this->starts_at->lessThanOrEqualTo(now());
    }

    public function hasValidResource(): bool
    {
        return (
            $this->resource_type === 'none'
            && $this->resource_id === 0
        ) || (
            !empty($this->resource_type)
            && $this->resource_type !== 'none'
            && $this->resource_id > 0
        );
    }

    public function isEffective(): bool
    {
        return $this->is_active
            && !$this->isRevoked()
            && !$this->isExpired()
            && $this->hasStarted()
            && $this->hasValidResource();
    }

    public function matchesResource(
        string $resourceType,
        int $resourceId
    ): bool {
        return $this->resource_type === $resourceType
            && $this->resource_id === $resourceId;
    }

    public function scopeEffective(
        Builder $query
    ): Builder {
        $now = now();

        return $query
            ->where('is_active', true)
            ->whereNull('revoked_at')
            ->where(function (Builder $query) use ($now) {
                $query
                    ->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $query) use ($now) {
                $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', $now);
            })
            ->where(function (Builder $query) {
                $query
                    ->where(function (Builder $query) {
                        $query
                            ->where('resource_type', 'none')
                            ->where('resource_id', 0);
                    })
                    ->orWhere(function (Builder $query) {
                        $query
                            ->where('resource_type', '!=', 'none')
                            ->where('resource_type', '!=', '')
                            ->where('resource_id', '>', 0);
                    });
            });
    }

    public function scopeForResource(
        Builder $query,
        string $resourceType,
        int $resourceId
    ): Builder {
        return $query
            ->where('resource_type', $resourceType)
            ->where('resource_id', $resourceId);
    }

    public function scopeOfType(
        Builder $query,
        string $scopeType
    ): Builder {
        return $query->where('scope_type', $scopeType);
    }
}