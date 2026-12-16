<?php

namespace App\Modules\Procurement\Services;

use InvalidArgumentException;

final class ProcurementFinancialRules
{
    public static function outstanding(
        int $accepted,
        int $paid
    ): int {
        if ($accepted < 0 || $paid < 0 || $paid > $accepted) {
            throw new InvalidArgumentException(
                'Invalid procurement financial state.'
            );
        }

        return $accepted - $paid;
    }

    public static function status(
        int $accepted,
        int $paid
    ): string {
        $remaining = self::outstanding($accepted, $paid);

        if ($accepted === 0) {
            return 'not_due';
        }

        if ($remaining === 0) {
            return 'paid';
        }

        return $paid === 0
            ? 'unpaid'
            : 'partially_paid';
    }

    public static function canSubmit(
        int $accepted,
        int $paid,
        int $pending,
        int $requested
    ): bool {
        $remaining = self::outstanding($accepted, $paid);

        return $pending >= 0
            && $pending <= $remaining
            && $requested > 0
            && $requested <= ($remaining - $pending);
    }

    public static function validChannel(string $channel): bool
    {
        return in_array(
            $channel,
            ['direct', 'platform'],
            true
        );
    }

    public static function canReview(
        string $status,
        int $submittedBy,
        int $reviewedBy
    ): bool {
        return $status === 'pending_review'
            && $submittedBy !== $reviewedBy;
    }
}