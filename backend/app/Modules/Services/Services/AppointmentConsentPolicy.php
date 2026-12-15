<?php

namespace App\Modules\Services\Services;

use InvalidArgumentException;

final class AppointmentConsentPolicy
{
    public function actorRole(
        int $actorId,
        int $customerId,
        int $expertId
    ): ?string {
        if ($customerId === $expertId) {
            return null;
        }

        return match ($actorId) {
            $customerId => 'customer',
            $expertId => 'expert',
            default => null,
        };
    }

    public function resultingStatus(
        ?string $customerDecision,
        ?string $expertDecision
    ): string {
        foreach ([
            $customerDecision,
            $expertDecision,
        ] as $decision) {
            if (!in_array(
                $decision,
                [null, 'confirmed', 'declined'],
                true
            )) {
                throw new InvalidArgumentException(
                    'Invalid appointment decision.'
                );
            }
        }

        if (
            $customerDecision === 'declined'
            || $expertDecision === 'declined'
        ) {
            return 'declined';
        }

        if (
            $customerDecision === 'confirmed'
            && $expertDecision === 'confirmed'
        ) {
            return 'confirmed';
        }

        return 'proposed';
    }
}