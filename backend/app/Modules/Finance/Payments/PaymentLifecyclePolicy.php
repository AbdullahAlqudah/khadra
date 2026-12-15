<?php

namespace App\Modules\Finance\Payments;

final class PaymentLifecyclePolicy
{
    public static function allows(
        string $current,
        string $target
    ): bool {
        $allowed = match ($current) {
            'created' => [
                'pending',
                'failed',
                'cancelled',
            ],
            'pending' => [
                'captured',
                'failed',
                'expired',
                'cancelled',
            ],
            'captured' => [
                'partially_refunded',
                'refunded',
            ],
            'partially_refunded' => [
                'partially_refunded',
                'refunded',
            ],
            default => [],
        };

        return in_array($target, $allowed, true);
    }

    public static function terminal(string $status): bool
    {
        return in_array($status, [
            'failed',
            'expired',
            'cancelled',
            'refunded',
        ], true);
    }
}