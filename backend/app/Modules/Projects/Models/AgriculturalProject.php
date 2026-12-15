<?php

namespace App\Modules\Projects\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AgriculturalProject extends Model
{
    protected $table = 'agricultural_projects';

    protected $guarded = ['*'];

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