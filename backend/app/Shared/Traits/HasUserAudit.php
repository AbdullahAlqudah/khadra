<?php

namespace App\Shared\Traits;

use App\Shared\Models\Audit\AuditLog;
use App\Shared\Models\Security\SecurityEvent;
use App\Shared\Models\Transactions\IdempotencyKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @mixin Model
 */
trait HasUserAudit
{
    public function auditLogs(): HasMany
    {
        return $this->hasMany(
            AuditLog::class,
            'actor_user_id'
        );
    }

    public function recentAuditLogs(): HasMany
    {
        return $this->auditLogs()
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function securityEvents(): HasMany
    {
        return $this->hasMany(
            SecurityEvent::class,
            'user_id'
        );
    }

    public function unresolvedSecurityEvents(): HasMany
    {
        return $this->securityEvents()
            ->unresolved();
    }

    public function highRiskSecurityEvents(): HasMany
    {
        return $this->securityEvents()
            ->highRisk();
    }

    public function unresolvedHighRiskSecurityEvents(): HasMany
    {
        return $this->securityEvents()
            ->unresolved()
            ->highRisk();
    }

    public function resolvedSecurityEvents(): HasMany
    {
        return $this->securityEvents()
            ->resolved();
    }

    public function handledSecurityEvents(): HasMany
    {
        return $this->hasMany(
            SecurityEvent::class,
            'resolved_by_user_id'
        )->resolved();
    }

    public function failedLoginEvents(): HasMany
    {
        return $this->securityEvents()
            ->where('event_type', 'login_failed');
    }

    public function successfulLoginEvents(): HasMany
    {
        return $this->securityEvents()
            ->where('event_type', 'login_success');
    }

    public function hasUnresolvedSecurityEvents(): bool
    {
        return $this->unresolvedSecurityEvents()
            ->exists();
    }

    public function hasUnresolvedHighRiskEvents(): bool
    {
        return $this->unresolvedHighRiskSecurityEvents()
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Idempotency Relationships
    |--------------------------------------------------------------------------
    */

    public function idempotencyKeys(): HasMany
    {
        return $this->hasMany(
            IdempotencyKey::class,
            'user_id'
        );
    }

    public function processingIdempotencyKeys(): HasMany
    {
        return $this->idempotencyKeys()
            ->processing()
            ->unexpired();
    }

    public function completedIdempotencyKeys(): HasMany
    {
        return $this->idempotencyKeys()
            ->completed();
    }
}
