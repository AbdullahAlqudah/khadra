<?php

namespace App\Modules\Services\Services;

final class AppointmentBookingPolicy
{
    public function canPropose(string $requestStatus): bool
    {
        return $requestStatus === 'accepted';
    }

    public function canRespond(
        string $requestStatus,
        string $appointmentStatus
    ): bool {
        return $requestStatus === 'accepted'
            && $appointmentStatus === 'proposed';
    }

    public function canCancel(
        string $requestStatus,
        string $appointmentStatus
    ): bool {
        return in_array(
            $requestStatus,
            ['accepted', 'scheduled'],
            true
        ) && in_array(
            $appointmentStatus,
            ['proposed', 'confirmed'],
            true
        );
    }

    public function canComplete(
        string $requestStatus,
        string $appointmentStatus
    ): bool {
        return $requestStatus === 'in_progress'
            && $appointmentStatus === 'confirmed';
    }

    public function canRead(
        int $actorId,
        int $customerId,
        int $expertId,
        bool $administrator = false
    ): bool {
        return $administrator
            || $actorId === $customerId
            || $actorId === $expertId;
    }

    public function canExpertRespond(
        int $actorId,
        int $expertId
    ): bool {
        return $actorId === $expertId;
    }
}