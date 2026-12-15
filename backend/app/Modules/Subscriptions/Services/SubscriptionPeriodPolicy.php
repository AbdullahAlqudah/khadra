<?php

namespace App\Modules\Subscriptions\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

final class SubscriptionPeriodPolicy
{
    public function end(
        CarbonInterface $start,
        string $interval
    ): CarbonImmutable {
        $date = CarbonImmutable::instance($start);

        return match ($interval) {
            'monthly' => $date->addMonthNoOverflow(),
            'yearly' => $date->addYearNoOverflow(),
            default => throw new InvalidArgumentException(
                'Unsupported billing interval.'
            ),
        };
    }

    public function active(
        object $record,
        CarbonInterface $at
    ): bool {
        if (
            ($record->status ?? null) !== 'active'
            || empty($record->starts_at)
            || empty($record->ends_at)
        ) {
            return false;
        }

        try {
            $start = CarbonImmutable::parse(
                $record->starts_at,
                config('app.timezone', 'UTC')
            );

            $end = CarbonImmutable::parse(
                $record->ends_at,
                config('app.timezone', 'UTC')
            );

            return $end->greaterThan($start)
                && $at->greaterThanOrEqualTo($start)
                && $at->lessThan($end);
        } catch (\Exception) {
            return false;
        }
    }
}