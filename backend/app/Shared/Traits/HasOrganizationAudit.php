<?php

namespace App\Shared\Traits;

use App\Shared\Models\Audit\AuditLog;
use App\Shared\Models\Transactions\DocumentSequence;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @mixin Model
 */
trait HasOrganizationAudit
{
    public function auditLogs(): HasMany
    {
        return $this->hasMany(
            AuditLog::class,
            'organization_id'
        );
    }

    public function recentAuditLogs(): HasMany
    {
        return $this->auditLogs()
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function creationAuditLogs(): HasMany
    {
        return $this->auditLogs()
            ->where('action', 'created');
    }

    public function updateAuditLogs(): HasMany
    {
        return $this->auditLogs()
            ->where('action', 'updated');
    }

    public function deletionAuditLogs(): HasMany
    {
        return $this->auditLogs()
            ->where('action', 'deleted');
    }

    public function approvalAuditLogs(): HasMany
    {
        return $this->auditLogs()
            ->where('action', 'approved');
    }

    public function rejectionAuditLogs(): HasMany
    {
        return $this->auditLogs()
            ->where('action', 'rejected');
    }

    public function financialAuditLogs(): HasMany
    {
        return $this->auditLogs()
            ->where('module', 'Finance');
    }

    public function workforceAuditLogs(): HasMany
    {
        return $this->auditLogs()
            ->where('module', 'Workforce');
    }

    public function inventoryAuditLogs(): HasMany
    {
        return $this->auditLogs()
            ->where('module', 'Inventory');
    }

    /*
    |--------------------------------------------------------------------------
    | Document Sequence Relationships
    |--------------------------------------------------------------------------
    */

    public function documentSequences(): HasMany
    {
        return $this->hasMany(
            DocumentSequence::class,
            'organization_id'
        );
    }

    public function activeDocumentSequences(): HasMany
    {
        return $this->documentSequences()
            ->active();
    }
}