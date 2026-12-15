<?php

namespace App\Modules\Garden\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantCareTask extends GardenRecord
{
    protected $fillable = [
        'garden_plant_id', 'task_type', 'title',
        'due_on', 'status', 'repeat_every_days',
        'completed_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'due_on' => 'date:Y-m-d',
            'completed_at' => 'datetime',
            'repeat_every_days' => 'integer',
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