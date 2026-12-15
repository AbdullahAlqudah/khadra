<?php

namespace App\Modules\Services\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AgriculturalServiceRequest extends Model
{
    protected $table = 'agricultural_service_requests';

    protected $fillable = ['agricultural_service_id','user_id','description','country_code','region','preferred_date','scheduled_date','status','started_at','completed_at'];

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