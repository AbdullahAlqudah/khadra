<?php

namespace App\Modules\Workforce\Enums;

enum ScheduleType: string
{
    case WorkingDay = 'working_day';
    case DayOff = 'day_off';
    case Holiday = 'holiday';
    case Leave = 'leave';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}