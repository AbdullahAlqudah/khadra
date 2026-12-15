<?php

namespace App\Modules\Nursery\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NurseryBatchEvent extends Model
{
    protected $table = 'nursery_batch_events';

    protected $fillable = ['nursery_production_batch_id','actor_user_id','request_key','event_type','quantity','stage','notes'];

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