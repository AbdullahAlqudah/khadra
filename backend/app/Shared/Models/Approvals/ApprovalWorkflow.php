<?php

namespace App\Shared\Models\Approvals;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ApprovalWorkflow extends BaseModel
{
    protected $table = 'approval_workflows';

    protected $fillable = [
        'code',
        'module',
        'name_ar',
        'name_en',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(
            ApprovalWorkflowVersion::class,
            'approval_workflow_id'
        );
    }

    public function publishedVersions(): HasMany
    {
        return $this->versions()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function currentVersion(): HasOne
    {
        return $this->hasOne(
            ApprovalWorkflowVersion::class,
            'approval_workflow_id'
        )->ofMany(
            [
                'version' => 'max',
                'id' => 'max',
            ],
            function ($query) {
                $query->where('status', 'published')
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now());
            }
        );
    }

    public function scopeActive(
        Builder $query
    ): Builder {
        return $query->where('is_active', true);
    }

    public function scopeForModule(
        Builder $query,
        string $module
    ): Builder {
        return $query->where('module', $module);
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function hasPublishedVersion(): bool
    {
        return $this->publishedVersions()->exists();
    }

    public function isOperational(): bool
    {
        return $this->isActive()
            && $this->hasPublishedVersion();
    }
}