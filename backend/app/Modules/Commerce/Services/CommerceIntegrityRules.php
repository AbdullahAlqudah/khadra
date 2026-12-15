<?php

namespace App\Modules\Commerce\Services;

use InvalidArgumentException;

final class CommerceIntegrityRules
{
    public function refundAllowed(
        int $captured,
        int $alreadyRefunded,
        int $requested
    ): bool {
        if (
            $captured < 0
            || $alreadyRefunded < 0
            || $requested <= 0
            || $alreadyRefunded > $captured
        ) {
            return false;
        }

        return $requested <=
            $captured - $alreadyRefunded;
    }

    public function settlementBalanced(
        int $gross,
        int $commission,
        int $refunds,
        int $net
    ): bool {
        if (
            min($gross, $commission, $refunds, $net) < 0
            || $commission > $gross
            || $refunds > $gross - $commission
        ) {
            return false;
        }

        return $net ===
            $gross - $commission - $refunds;
    }

    public function journalBalanced(
        array $debits,
        array $credits
    ): bool {
        if ($debits === [] || $credits === []) {
            return false;
        }

        $debitTotal = $this->sum($debits);
        $creditTotal = $this->sum($credits);

        return $debitTotal > 0
            && $debitTotal === $creditTotal;
    }

    public function sum(array $amounts): int
    {
        $total = 0;

        foreach ($amounts as $amount) {
            if (!is_int($amount) || $amount < 0) {
                throw new InvalidArgumentException(
                    'Amounts must be non-negative integers.'
                );
            }

            if ($amount > PHP_INT_MAX - $total) {
                throw new InvalidArgumentException(
                    'Monetary amount overflow.'
                );
            }

            $total += $amount;
        }

        return $total;
    }
}