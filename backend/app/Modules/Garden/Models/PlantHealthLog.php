<?php

namespace App\Modules\Garden\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantHealthLog extends GardenRecord
{
    protected $fillable = [
        'garden_plant_id', 'plant_health_condition_id',
        'observed_on', 'symptoms', 'severity',
        'status', 'actions_taken', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'observed_on' => 'date:Y-m-d',
            'resolved_at' => 'datetime',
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