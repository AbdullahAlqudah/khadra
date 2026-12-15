<?php

namespace App\Modules\Garden\Models;

use App\Modules\Agriculture\Models\PlantSpecies;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GardenPlant extends GardenRecord
{
    protected $fillable = [
        'garden_id', 'plant_species_id', 'name',
        'quantity', 'planted_on', 'growth_stage',
        'status', 'notes',
    ];

    protected function casts(): array
    {
        return ['planted_on' => 'date:Y-m-d'];
    }

    public function garden(): BelongsTo
    {
        return $this->belongsTo(Garden::class);
    }

    public function species(): BelongsTo
    {
        return $this->belongsTo(
            PlantSpecies::class,
            'plant_species_id'
        );
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(PlantCareTask::class);
    }

    public function growthLogs(): HasMany
    {
        return $this->hasMany(PlantGrowthLog::class);
    }

    public function healthLogs(): HasMany
    {
        return $this->hasMany(PlantHealthLog::class);
    }
}