<?php

namespace App\Modules\Subscriptions\Services;

final class SubscriptionLifecycle
{
    public const STATES = [
        'pending',
        'active',
        'cancelled',
        'expired',
    ];

    public function canTransition(
        string $from,
        string $to
    ): bool {
        if (
            !in_array($from, self::STATES, true)
            || !in_array($to, self::STATES, true)
        ) {
            return false;
        }

        if ($from === $to) {
            return true;
        }

        return match ($from) {
            'pending' => in_array(
                $to,
                ['active', 'cancelled'],
                true
            ),

            'active' => in_array(
                $to,
                ['expired', 'cancelled'],
                true
            ),

            default => false,
        };
    }
}