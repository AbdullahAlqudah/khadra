<?php

namespace App\Modules\Procurement\Services;

final class SupplierOrderResponsePolicy
{
    public static function actions(
        string $orderStatus,
        ?string $responseStatus
    ): array {
        if ($orderStatus !== 'ordered') {
            return [];
        }

        return match ($responseStatus) {
            null => ['accepted', 'declined'],
            'accepted' => ['preparing'],
            'preparing' => ['dispatched'],
            default => [],
        };
    }

    public static function allows(
        string $orderStatus,
        ?string $current,
        string $target
    ): bool {
        return in_array(
            $target,
            self::actions($orderStatus, $current),
            true
        );
    }
}