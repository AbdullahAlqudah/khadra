<?php

namespace App\Modules\Services\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AgriculturalServiceAppointment extends Model
{
    protected $table = 'agricultural_service_appointments';

    protected $fillable = [
        'agricultural_service_request_id',
        'expert_user_id',
        'created_by_user_id',
        'consultation_mode',
        'starts_at',
        'ends_at',
        'status',
        'responded_at',
        'cancelled_at',
        'completed_at',
    ];

    protected $hidden = [
        'id',
        'agricultural_service_request_id',
        'expert_user_id',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'responded_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $appointment): void {
            $appointment->public_id ??= (string) Str::ulid();
        });
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(
            AgriculturalServiceRequest::class,
            'agricultural_service_request_id'
        );
    }

    public function expert(): BelongsTo
    {
        return $this->belongsTo(User::class, 'expert_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}