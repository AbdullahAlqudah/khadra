<?php

namespace App\Modules\Procurement\Services;

use App\Modules\Inventory\Services\InventoryIntegrityRules;

final class ReceiptIntegrityRules
{
    public function validQuantities(
        int $received,
        int $accepted,
        int $rejected,
        int $previouslyReceived,
        int $ordered
    ): bool {
        $rules = new InventoryIntegrityRules();

        return $rules->validReceipt(
            $received,
            $accepted,
            $rejected
        )
            && $rules->validOrderProgress(
                $ordered,
                $previouslyReceived
            )
            && $received <= $ordered - $previouslyReceived;
    }

    public function requiresBatch(
        ?string $number,
        ?string $manufacturedAt,
        ?string $expiresAt
    ): bool {
        return trim((string) $number) !== ''
            || $manufacturedAt !== null
            || $expiresAt !== null;
    }

    public function batchNumber(
        ?string $number,
        int $receiptLineId
    ): string {
        $number = trim((string) $number);

        return $number !== ''
            ? $number
            : 'GR-LINE-'.$receiptLineId;
    }

    public function movementReference(
        string $receiptPublicId,
        int $lineId
    ): string {
        return strtolower($receiptPublicId).':'.$lineId;
    }
}