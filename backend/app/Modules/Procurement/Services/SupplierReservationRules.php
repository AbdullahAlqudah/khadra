<?php

namespace App\Modules\Procurement\Services;

use InvalidArgumentException;

final class SupplierReservationRules
{
    public static function freeQuantity(
        int $available,
        int $reserved
    ): int {
        if ($available < 0 || $reserved < 0 || $reserved > $available) {
            throw new InvalidArgumentException(
                'Invalid supplier stock state.'
            );
        }

        return $available - $reserved;
    }

    public static function canReserve(
        int $available,
        int $reserved,
        int $requested
    ): bool {
        return $requested > 0
            && $requested <= self::freeQuantity(
                $available,
                $reserved
            );
    }

    public static function canDispatch(
        int $available,
        int $reserved,
        int $requested
    ): bool {
        self::freeQuantity($available, $reserved);

        return $requested > 0
            && $requested <= $reserved
            && $requested <= $available;
    }

    public static function canTransition(
        string $current,
        string $target
    ): bool {
        return $current === 'reserved'
            && in_array(
                $target,
                ['dispatched', 'released'],
                true
            );
    }
}