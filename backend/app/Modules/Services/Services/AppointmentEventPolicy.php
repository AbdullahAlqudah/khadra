<?php

namespace App\Modules\Services\Services;

use InvalidArgumentException;

final class AppointmentEventPolicy
{
    public const TYPES = [
        'appointment_proposed',
        'customer_accepted',
        'customer_declined',
        'expert_accepted',
        'expert_declined',
        'appointment_confirmed',
        'appointment_declined',
        'appointment_cancelled',
        'appointment_expired',
        'appointment_completed',
    ];

    public function responseType(
        string $role,
        string $decision
    ): string {
        if (!in_array($role, ['customer', 'expert'], true)) {
            throw new InvalidArgumentException(
                'Invalid appointment participant role.'
            );
        }

        if (!in_array(
            $decision,
            ['confirmed', 'declined'],
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid appointment response.'
            );
        }

        return $role . '_' . (
            $decision === 'confirmed'
                ? 'accepted'
                : 'declined'
        );
    }

    public function transitionType(
        ?string $previous,
        string $current
    ): ?string {
        if ($previous === $current) {
            return null;
        }

        return match ($current) {
            'proposed' => $previous === null
                ? 'appointment_proposed'
                : null,

            'confirmed' => 'appointment_confirmed',
            'declined' => 'appointment_declined',
            'cancelled' => 'appointment_cancelled',
            'completed' => 'appointment_completed',

            default => null,
        };
    }

    public function recipients(
        int $customerId,
        int $expertId,
        ?int $actorId = null
    ): array {
        $recipients = array_unique([
            $customerId,
            $expertId,
        ]);

        return array_values(
            array_filter(
                $recipients,
                fn (int $id): bool =>
                    $id > 0 && $id !== $actorId
            )
        );
    }
}