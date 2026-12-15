<?php

namespace App\Modules\Commerce\Payments;

final class TransferLifecycle
{
    public const STATES = [
        'submitted',
        'under_review',
        'statement_matched',
        'rejected',
        'reconciled',
    ];

    public function allows(
        string $current,
        string $next
    ): bool {
        if (
            !in_array($current, self::STATES, true)
            || !in_array($next, self::STATES, true)
        ) {
            return false;
        }

        if ($current === $next) {
            return true;
        }

        return match ($current) {
            'submitted' => in_array(
                $next,
                ['under_review', 'rejected'],
                true
            ),

            'under_review' => in_array(
                $next,
                ['statement_matched', 'rejected'],
                true
            ),

            'statement_matched' => $next === 'reconciled',

            default => false,
        };
    }

    public function collected(string $status): bool
    {
        return $status === 'reconciled';
    }
}