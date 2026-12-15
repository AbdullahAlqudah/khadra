<?php

namespace App\Modules\Workforce\Models;

use App\Models\User;
use App\Shared\Models\BaseModel;
use App\Shared\Models\Reference\Currency;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeCompensation extends BaseModel
{
    protected $table = 'employee_compensations';

    protected $hidden = [
        'base_amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'base_amount' => 'decimal:3',
            'effective_from' => 'date',
            'effective_until' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'approved_by_user_id'
        );
    }

    public function isApproved(): bool
    {
        return $this->approved_by_user_id !== null;
    }

    public function isMonthly(): bool
    {
        return $this->payment_frequency === 'monthly';
    }

    public function isWeekly(): bool
    {
        return $this->payment_frequency === 'weekly';
    }

    public function isDaily(): bool
    {
        return $this->payment_frequency === 'daily';
    }

    public function hasStarted(): bool
    {
        return $this->effective_from === null
            || $this->effective_from->lte(today());
    }

    public function hasEnded(): bool
    {
        return $this->effective_until !== null
            && $this->effective_until->lt(today());
    }

    public function hasValidDates(): bool
    {
        return $this->effective_from === null
            || $this->effective_until === null
            || $this->effective_until->gte(
                $this->effective_from
            );
    }

    public function hasValidAmount(): bool
    {
        return $this->base_amount !== null
            && is_numeric($this->base_amount)
            && $this->base_amount >= 0;
    }

    public function isEffective(): bool
    {
        return $this->isApproved()
            && $this->hasStarted()
            && !$this->hasEnded()
            && $this->hasValidDates()
            && $this->hasValidAmount()
            && $this->currency !== null;
    }
}
