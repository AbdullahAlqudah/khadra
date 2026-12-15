<?php

namespace App\Shared\Models\Measurement;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitConversion extends BaseModel
{
    protected $table = 'unit_conversions';

    protected $fillable = [
        'from_unit_id',
        'to_unit_id',
        'factor',
        'offset',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'factor' => 'decimal:12',
            'offset' => 'decimal:12',
            'is_active' => 'boolean',
        ];
    }

    public function fromUnit(): BelongsTo
    {
        return $this->belongsTo(
            Unit::class,
            'from_unit_id'
        );
    }

    public function toUnit(): BelongsTo
    {
        return $this->belongsTo(
            Unit::class,
            'to_unit_id'
        );
    }
}