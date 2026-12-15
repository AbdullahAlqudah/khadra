<?php

namespace App\Modules\Services\Services;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;

final class AppointmentWindow
{
    public readonly DateTimeImmutable $startsAt;
    public readonly DateTimeImmutable $endsAt;

    public function __construct(
        DateTimeInterface $startsAt,
        DateTimeInterface $endsAt
    ) {
        $utc = new DateTimeZone('UTC');

        $this->startsAt = DateTimeImmutable::createFromInterface(
            $startsAt
        )->setTimezone($utc);

        $this->endsAt = DateTimeImmutable::createFromInterface(
            $endsAt
        )->setTimezone($utc);

        $duration = $this->durationSeconds();

        if ($duration < 900 || $duration > 28800) {
            throw new InvalidArgumentException(
                'Appointment duration must be between 15 minutes and 8 hours.'
            );
        }
    }

    public function durationSeconds(): int
    {
        return $this->endsAt->getTimestamp()
            - $this->startsAt->getTimestamp();
    }

    public function overlaps(self $other): bool
    {
        return $this->startsAt < $other->endsAt
            && $this->endsAt > $other->startsAt;
    }

    public function isFuture(DateTimeInterface $now): bool
    {
        return $this->startsAt > $now;
    }

    public function hasStarted(DateTimeInterface $now): bool
    {
        return $this->startsAt <= $now;
    }

    public function toArray(): array
    {
        return [
            'starts_at' => $this->startsAt->format(DATE_ATOM),
            'ends_at' => $this->endsAt->format(DATE_ATOM),
            'duration_seconds' => $this->durationSeconds(),
        ];
    }
}