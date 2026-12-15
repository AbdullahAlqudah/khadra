<?php

namespace App\Modules\Inventory\Services;

final class BatchAllocationLifecycle
{
    public const TERMINAL = [
        'consumed',
        'released',
        'expired',
    ];

    public function canTransition(
        string $current,
        string $target
    ): bool {
        if (!in_array(
            $current,
            ['held', ...self::TERMINAL],
            true
        )) {
            return false;
        }

        if (!in_array(
            $target,
            self::TERMINAL,
            true
        )) {
            return false;
        }

        return $current === 'held'
            || $current === $target;
    }

    public function validQuantity(int $quantity): bool
    {
        return $quantity > 0
            && $quantity <= 1_000_000_000_000;
    }

    public function available(
        int $quantity,
        int $held
    ): int {
        if (
            $quantity < 0
            || $quantity > 1_000_000_000_000
            || $held < 0
            || $held > $quantity
        ) {
            throw new \DomainException(
                'Invalid batch reservation balance.'
            );
        }

        return $quantity - $held;
    }

    public function matchesReservation(
        int $reserved,
        array $quantities
    ): bool {
        if (!$this->validQuantity($reserved)) {
            return false;
        }

        $remaining = $reserved;

        foreach ($quantities as $quantity) {
            if (
                !is_int($quantity)
                || !$this->validQuantity($quantity)
                || $quantity > $remaining
            ) {
                return false;
            }

            $remaining -= $quantity;
        }

        return $remaining === 0;
    }
}