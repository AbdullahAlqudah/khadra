<?php

namespace App\Modules\Services\Services;

use InvalidArgumentException;
use DomainException;

final class AppointmentLifecycle
{
    public const BLOCKING_STATES = [
        'proposed',
        'confirmed',
    ];

    private const TRANSITIONS = [
        'proposed' => [
            'confirmed',
            'declined',
            'cancelled',
        ],
        'confirmed' => [
            'cancelled',
            'completed',
        ],
        'declined' => [],
        'cancelled' => [],
        'completed' => [],
    ];

    public static function canTransition(
        string $current,
        string $next
    ): bool {
        return in_array(
            $next,
            self::TRANSITIONS[$current] ?? [],
            true
        );
    }

    public static function ensureTransition(
        string $current,
        string $next
    ): void {
        if (!array_key_exists($current, self::TRANSITIONS)) {
            throw new InvalidArgumentException(
                'Unknown appointment status.'
            );
        }

        if (!self::canTransition($current, $next)) {
            throw new DomainException(
                'Invalid appointment transition.'
            );
        }
    }

    public static function blocksAvailability(string $status): bool
    {
        return in_array($status, self::BLOCKING_STATES, true);
    }
}