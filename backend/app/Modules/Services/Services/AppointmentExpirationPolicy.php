<?php

namespace App\Modules\Services\Services;

use DateTimeInterface;

final class AppointmentExpirationPolicy
{
    public function hasExpired(
        string $status,
        DateTimeInterface $startsAt,
        DateTimeInterface $now
    ): bool {
        return $status === 'proposed'
            && $startsAt->getTimestamp() <= $now->getTimestamp();
    }

    public function blocksAvailability(
        string $status,
        DateTimeInterface $startsAt,
        DateTimeInterface $now
    ): bool {
        return AppointmentLifecycle::blocksAvailability($status)
            && !$this->hasExpired($status, $startsAt, $now);
    }
}