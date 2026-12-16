<?php

namespace App\Modules\Procurement\Services;

use InvalidArgumentException;

final class ProcurementAllocationRules
{
    public static function allocate(
        int $totalMinor,
        int $orderedMilli,
        int $acceptedMilli
    ): int {
        if ($totalMinor < 0
            || $orderedMilli <= 0
            || $acceptedMilli < 0
            || $acceptedMilli > $orderedMilli) {
            throw new InvalidArgumentException(
                'Invalid allocation inputs.'
            );
        }

        if ($acceptedMilli === 0 || $totalMinor === 0) {
            return 0;
        }

        if ($acceptedMilli === $orderedMilli) {
            return $totalMinor;
        }

        if ($totalMinor > intdiv(PHP_INT_MAX, $acceptedMilli)) {
            throw new InvalidArgumentException(
                'Allocation exceeds supported integer limits.'
            );
        }

        $numerator = $totalMinor * $acceptedMilli;

        $quotient = intdiv($numerator, $orderedMilli);
        $remainder = $numerator % $orderedMilli;

        $half = intdiv($orderedMilli, 2)
            + ($orderedMilli % 2);

        return $quotient + ($remainder >= $half ? 1 : 0);
    }

    public static function incremental(
        int $totalMinor,
        int $orderedMilli,
        int $previousAcceptedMilli,
        int $newAcceptedMilli
    ): int {
        if ($newAcceptedMilli < $previousAcceptedMilli) {
            throw new InvalidArgumentException(
                'Accepted quantity cannot decrease.'
            );
        }

        return self::allocate(
            $totalMinor,
            $orderedMilli,
            $newAcceptedMilli
        ) - self::allocate(
            $totalMinor,
            $orderedMilli,
            $previousAcceptedMilli
        );
    }
}