<?php

namespace App\Modules\Procurement\Services;

final class SupplierReceiptPolicy
{
    public static function allows(
        string $orderStatus,
        ?string $supplierResponse
    ): bool {
        if (!in_array($orderStatus, [
            'ordered',
            'partially_received',
        ], true)) {
            return false;
        }

        return in_array($supplierResponse, [
            null,
            'accepted',
            'preparing',
            'dispatched',
        ], true);
    }
}