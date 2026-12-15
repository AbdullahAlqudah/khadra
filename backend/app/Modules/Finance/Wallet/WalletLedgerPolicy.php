<?php

namespace App\Modules\Finance\Wallet;

use InvalidArgumentException;

final class WalletLedgerPolicy
{
    public const MAX_AMOUNT = 1000000000000;

    public function balances(
        int $sourceBalance,
        int $destinationBalance,
        int $amount
    ): array {
        if (
            $sourceBalance < 0
            || $destinationBalance < 0
            || $amount <= 0
            || $amount > self::MAX_AMOUNT
            || $sourceBalance > self::MAX_AMOUNT
            || $destinationBalance > self::MAX_AMOUNT
        ) {
            throw new InvalidArgumentException(
                'Invalid wallet amount.'
            );
        }

        if ($amount > $sourceBalance) {
            throw new InvalidArgumentException(
                'Insufficient wallet balance.'
            );
        }

        if (
            $destinationBalance
            > self::MAX_AMOUNT - $amount
        ) {
            throw new InvalidArgumentException(
                'Wallet balance limit exceeded.'
            );
        }

        return [
            'source' => $sourceBalance - $amount,
            'destination' => $destinationBalance + $amount,
        ];
    }

    public function compatible(
        object $source,
        object $destination
    ): bool {
        return isset(
            $source->id,
            $destination->id,
            $source->currency_id,
            $destination->currency_id,
            $source->mode,
            $destination->mode,
            $source->status,
            $destination->status
        )
            && (int) $source->id !== (int) $destination->id
            && (int) $source->currency_id
                === (int) $destination->currency_id
            && $source->mode === 'sandbox'
            && $destination->mode === 'sandbox'
            && $source->status === 'active'
            && $destination->status === 'active';
    }

    public function digest(
        int $source,
        int $destination,
        int $amount,
        string $sourceType,
        string $sourceReference
    ): string {
        return hash('sha256', json_encode([
            $source,
            $destination,
            $amount,
            $sourceType,
            $sourceReference,
        ], JSON_THROW_ON_ERROR));
    }
}