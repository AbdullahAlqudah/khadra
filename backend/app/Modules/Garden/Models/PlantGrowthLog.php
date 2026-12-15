<?php

namespace App\Modules\Garden\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantGrowthLog extends GardenRecord
{
    protected $fillable = [
        'garden_plant_id', 'observed_on', 'height_cm',
        'leaf_count', 'growth_stage', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'observed_on' => 'date:Y-m-d',
            'height_cm' => 'decimal:2',
        ];
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(
            GardenPlant::class,
            'garden_plant_id'
        );
    }
}