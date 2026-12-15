<?php

namespace App\Modules\Equipment\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

class RentalRules
{
    public static function days(string $start, string $end): int
    {
        $from = CarbonImmutable::parse($start)->startOfDay();
        $to = CarbonImmutable::parse($end)->startOfDay();

        if ($to->lessThan($from)) {
            throw new InvalidArgumentException('Invalid rental period.');
        }

        return (int) $from->diffInDays($to) + 1;
    }

    public static function overlaps(
        string $firstStart,
        string $firstEnd,
        string $secondStart,
        string $secondEnd
    ): bool {
        self::days($firstStart, $firstEnd);
        self::days($secondStart, $secondEnd);

        return $firstStart <= $secondEnd &&
            $secondStart <= $firstEnd;
    }

    public static function total(int $rate, int $days): int
    {
        if (
            $rate < 0 ||
            $days < 1 ||
            $days > 365 ||
            $rate > intdiv(PHP_INT_MAX, $days)
        ) {
            throw new InvalidArgumentException('Invalid rental amount.');
        }

        return $rate * $days;
    }
}