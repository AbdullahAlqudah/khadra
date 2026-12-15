<?php

namespace App\Modules\Services\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AgriculturalService extends Model
{
    protected $table = 'agricultural_services';

    protected $fillable = ['organization_id','name_ar','name_en','description_ar','description_en','service_type','is_active'];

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