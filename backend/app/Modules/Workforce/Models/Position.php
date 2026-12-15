<?php

namespace App\Modules\Workforce\Models;

use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Position extends BaseModel
{
    use HasPublicId;

    protected $table = 'positions';

    protected $fillable = [
        'code',
        'title_ar',
        'title_en',
        'description_ar',
        'description_en',
        'job_level',
    ];

    protected function casts(): array
    {
        return [
            'is_managerial' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function employeeAssignments(): HasMany
    {
        return $this->hasMany(
            EmployeeAssignment::class
        );
    }

    public function activeEmployeeAssignments(): HasMany
    {
        return $this->employeeAssignments()
            ->where('status', 'active')
            ->whereDate('starts_at', '<=', today())
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', today());
            });
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function isManagerial(): bool
    {
        return (bool) $this->is_managerial;
    }

    public function isOperational(): bool
    {
        return $this->isActive()
            && ($this->department?->isActive() ?? false)
            && (
                $this->department?->organization?->isActive()
                ?? false
            );
    }
}