<?php

namespace App\Modules\Procurement\Services;

final class ReceiptQualityPolicy
{
    public function valid(
        int $received,
        int $accepted,
        int $rejected
    ): bool {
        return $received > 0
            && $accepted >= 0
            && $rejected >= 0
            && $accepted <= $received
            && $rejected === $received - $accepted;
    }

    public function classify(
        int $received,
        int $accepted,
        int $rejected
    ): string {
        if (!$this->valid($received, $accepted, $rejected)) {
            return 'invalid';
        }

        if ($rejected === 0) {
            return 'fully_accepted';
        }

        if ($accepted === 0) {
            return 'fully_rejected';
        }

        return 'partially_accepted';
    }

    public function percentage(
        int $count,
        int $total
    ): ?float {
        if ($total <= 0 || $count < 0 || $count > $total) {
            return null;
        }

        return round($count / $total * 100, 2);
    }
}