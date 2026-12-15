<?php

namespace App\Modules\Workforce\Models;

use App\Models\User;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeStatusHistory extends BaseModel
{
    protected $table = 'employee_status_history';

    public $timestamps = false;

    protected $hidden = [
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'changed_by_user_id'
        );
    }

    public function isInitialStatus(): bool
    {
        return $this->previous_status === null;
    }

    public function isActivation(): bool
    {
        return $this->new_status === 'active';
    }

    public function isSuspension(): bool
    {
        return $this->new_status === 'suspended';
    }

    public function isTermination(): bool
    {
        return $this->new_status === 'terminated';
    }

    public function hasStatusChanged(): bool
    {
        return $this->previous_status
            !== $this->new_status;
    }
}