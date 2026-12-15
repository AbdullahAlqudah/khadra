<?php

namespace App\Shared\Models\Measurement;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends BaseModel
{
    protected $table = 'units';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'symbol',
        'dimension',
        'is_base_unit',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_base_unit' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function outgoingConversions(): HasMany
    {
        return $this->hasMany(
            UnitConversion::class,
            'from_unit_id'
        );
    }

    public function incomingConversions(): HasMany
    {
        return $this->hasMany(
            UnitConversion::class,
            'to_unit_id'
        );
    }
}