<?php

namespace App\Shared\Models\Professional;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpertSpecialization extends BaseModel
{
    protected $table = 'expert_specializations';

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    public function expertProfile(): BelongsTo
    {
        return $this->belongsTo(
            ExpertProfile::class
        );
    }

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(
            Specialization::class
        );
    }

    public function isPrimary(): bool
    {
        return (bool) $this->is_primary;
    }

    public function isSpecializationActive(): bool
    {
        return $this->specialization?->isActive()
            ?? false;
    }
}