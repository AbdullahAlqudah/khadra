<?php

namespace App\Modules\Nursery\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NurseryProductionBatch extends Model
{
    protected $table = 'nursery_production_batches';

    protected $fillable = ['organization_id','plant_species_id','created_by','reference','propagation_method','initial_quantity','lost_quantity','started_on','expected_ready_on','stage','status','notes'];

    protected static function booted(): void
    {
        static::creating(function (Model $model): void {
            $model->public_id = (string) Str::ulid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}