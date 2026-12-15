<?php

namespace App\Modules\Services\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AgriculturalServiceQuote extends Model
{
    protected $table = 'agricultural_service_quotes';

    protected $fillable = ['agricultural_service_request_id','created_by','amount','currency_code','scope','valid_until','status','accepted_at'];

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