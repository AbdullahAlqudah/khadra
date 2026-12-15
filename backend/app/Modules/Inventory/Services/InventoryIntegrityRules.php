<?php

namespace App\Modules\Inventory\Services;

final class InventoryIntegrityRules
{
    public const MAX_QUANTITY = 1_000_000_000_000;

    public function validBalance(
        int $onHand,
        int $reserved
    ): bool {
        return $reserved >= 0
            && $onHand >= $reserved
            && $onHand <= self::MAX_QUANTITY;
    }

    public function available(
        int $onHand,
        int $reserved
    ): int {
        if (!$this->validBalance($onHand, $reserved)) {
            throw new \InvalidArgumentException(
                'Invalid inventory balance.'
            );
        }

        return $onHand - $reserved;
    }

    public function validReceipt(
        int $received,
        int $accepted,
        int $rejected
    ): bool {
        return $received > 0
            && $received <= self::MAX_QUANTITY
            && $accepted >= 0
            && $accepted <= $received
            && $rejected === $received - $accepted;
    }

    public function validOrderProgress(
        int $ordered,
        int $received
    ): bool {
        return $ordered > 0
            && $received >= 0
            && $received <= $ordered;
    }

    public function canTransfer(
        int $onHand,
        int $reserved,
        int $quantity
    ): bool {
        return $this->validBalance($onHand, $reserved)
            && $quantity > 0
            && $quantity <= $onHand - $reserved;
    }
}