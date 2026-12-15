<?php

namespace App\Modules\Garden\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Garden extends GardenRecord
{
    protected $fillable = [
        'user_id', 'name', 'environment', 'country_code',
        'region', 'area_m2', 'notes', 'status',
    ];

    protected function casts(): array
    {
        return ['area_m2' => 'decimal:2'];
    }

    public function plants(): HasMany
    {
        return $this->hasMany(GardenPlant::class);
    }
}