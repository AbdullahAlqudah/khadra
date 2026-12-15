<?php

namespace App\Modules\Finance\Wallet;

use InvalidArgumentException;

final class WalletBalanceReplayPolicy
{
    public function apply(
        int $balance,
        string $direction,
        int $amount,
        int $recordedBalance
    ): int {
        if (
            $balance < 0
            || $balance > WalletLedgerPolicy::MAX_AMOUNT
            || $amount <= 0
            || $amount > WalletLedgerPolicy::MAX_AMOUNT
        ) {
            throw new InvalidArgumentException(
                'Invalid ledger entry.'
            );
        }

        $next = match ($direction) {
            'debit' => $balance - $amount,
            'credit' => $balance + $amount,
            default => throw new InvalidArgumentException(
                'Invalid ledger direction.'
            ),
        };

        if (
            $next < 0
            || $next > WalletLedgerPolicy::MAX_AMOUNT
            || $next !== $recordedBalance
        ) {
            throw new InvalidArgumentException(
                'Ledger balance history is inconsistent.'
            );
        }

        return $next;
    }
}