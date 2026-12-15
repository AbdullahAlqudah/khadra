<?php

namespace App\Modules\Garden\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

abstract class GardenRecord extends Model
{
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