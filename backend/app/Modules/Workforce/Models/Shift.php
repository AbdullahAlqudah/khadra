<?php

namespace App\Modules\Workforce\Models;

use App\Modules\Organizations\Models\Organization;
use App\Shared\Models\BaseModel;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends BaseModel
{
    protected $table = 'shifts';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'start_time',
        'end_time',
        'timezone',
        'break_minutes',
        'grace_period_minutes',
        'crosses_midnight',
    ];

    protected function casts(): array
    {
        return [
            'break_minutes' => 'integer',
            'grace_period_minutes' => 'integer',
            'crosses_midnight' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(
            Organization::class
        );
    }

    public function employeeSchedules(): HasMany
    {
        return $this->hasMany(
            EmployeeSchedule::class
        );
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function crossesMidnight(): bool
    {
        return (bool) $this->crosses_midnight;
    }

    public function hasValidTimezone(): bool
    {
        return in_array(
            $this->timezone,
            DateTimeZone::listIdentifiers(
                DateTimeZone::ALL_WITH_BC
            ),
            true
        );
    }

    public function hasValidTimes(): bool
    {
        if (
            !$this->start_time
            || !$this->end_time
        ) {
            return false;
        }

        if ($this->crossesMidnight()) {
            return $this->end_time < $this->start_time;
        }

        return $this->end_time > $this->start_time;
    }

    public function getScheduledStart(
        string $workDate
    ): CarbonImmutable {
        return CarbonImmutable::parse(
            $workDate . ' ' . $this->start_time,
            $this->timezone
        );
    }

    public function getScheduledEnd(
        string $workDate
    ): CarbonImmutable {
        $end = CarbonImmutable::parse(
            $workDate . ' ' . $this->end_time,
            $this->timezone
        );

        return $this->crossesMidnight()
            ? $end->addDay()
            : $end;
    }

    public function getDurationMinutes(
        string $workDate
    ): int {
        if (
            !$this->hasValidTimes()
            || !$this->hasValidTimezone()
        ) {
            return 0;
        }

        return (int) $this
            ->getScheduledStart($workDate)
            ->diffInMinutes(
                $this->getScheduledEnd($workDate)
            );
    }

    public function getWorkingMinutes(
        string $workDate
    ): int {
        return max(
            0,
            $this->getDurationMinutes($workDate)
                - (int) $this->break_minutes
        );
    }

    public function hasValidBreak(
        string $workDate
    ): bool {
        $duration = $this->getDurationMinutes(
            $workDate
        );

        return $duration > 0
            && $this->break_minutes !== null
            && $this->break_minutes >= 0
            && $this->break_minutes < $duration;
    }

    public function isOperational(): bool
    {
        return $this->isActive()
            && $this->hasValidTimes()
            && $this->hasValidTimezone()
            && ($this->organization?->isActive() ?? false);
    }
}