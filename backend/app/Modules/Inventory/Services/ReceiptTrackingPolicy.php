<?php

namespace App\Modules\Inventory\Services;

final class ReceiptTrackingPolicy
{
    public function permits(
        int $onHandAfterReceipt,
        int $accepted,
        int $existingBatchTotal,
        int $reserved,
        int $allocated
    ): bool {
        if (
            $accepted <= 0
            || $onHandAfterReceipt < $accepted
            || $existingBatchTotal < 0
            || $reserved < 0
            || $allocated < 0
        ) {
            return false;
        }

        $previousStock = $onHandAfterReceipt - $accepted;

        return $previousStock === $existingBatchTotal
            && $reserved <= $previousStock
            && $allocated === $reserved;
    }
}