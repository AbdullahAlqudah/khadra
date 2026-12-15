<?php

namespace App\Modules\Inventory\Services;

final class BatchPostingPolicy
{
    public function permitsAdjustment(
        int $onHand,
        int $delta,
        int $batchTotal,
        int $reserved,
        bool $tracked
    ): bool {
        $next = $onHand + $delta;

        if (
            $onHand < 0
            || $reserved < 0
            || $reserved > $onHand
            || $batchTotal < 0
            || $next < $reserved
            || $next > 1_000_000_000_000
        ) {
            return false;
        }

        if (!$tracked) {
            return $batchTotal === 0;
        }

        return $next === $batchTotal;
    }
}