<?php

namespace App\Modules\Procurement\Services;

final class ProcurementWorkflowRules
{
    public static function canCancel(
        string $orderStatus,
        ?string $supplierStatus,
        bool $hasReceipts
    ): bool {
        if ($hasReceipts) {
            return false;
        }

        if (!in_array($orderStatus, ['draft', 'ordered'], true)) {
            return false;
        }

        return in_array($supplierStatus, [
            null,
            'accepted',
            'preparing',
            'declined',
        ], true);
    }

    public static function canRespond(
        string $orderStatus,
        ?string $supplierStatus,
        string $target,
        bool $hasReceipts
    ): bool {
        if ($hasReceipts) {
            return false;
        }

        return SupplierOrderResponsePolicy::allows(
            $orderStatus,
            $supplierStatus,
            $target
        );
    }

    public static function canReceiveManagedStock(
        string $orderStatus,
        ?string $supplierStatus
    ): bool {
        return in_array(
            $orderStatus,
            ['ordered', 'partially_received'],
            true
        ) && $supplierStatus === 'dispatched';
    }

    public static function validMapping(
        int $orderSupplier,
        int $productSupplier,
        int $orderVariant,
        int $productVariant,
        int $orderCurrency,
        int $productCurrency,
        string $orderUnit,
        string $productUnit
    ): bool {
        $orderUnit = trim($orderUnit);
        $productUnit = trim($productUnit);

        return $orderSupplier === $productSupplier
            && $orderVariant === $productVariant
            && $orderCurrency === $productCurrency
            && $orderUnit !== ''
            && $orderUnit === $productUnit;
    }
}