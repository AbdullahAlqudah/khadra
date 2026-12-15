<?php

namespace App\Modules\Commerce\Payments;

use InvalidArgumentException;

final class PaymentAmountPolicy
{
    public function validate(
        int $amountMinor,
        string $currency
    ): void {
        if ($amountMinor <= 0 || $amountMinor > 1000000000000) {
            throw new InvalidArgumentException(
                'Invalid payment amount.'
            );
        }

        if (!preg_match('/^[A-Z]{3}$/D', $currency)) {
            throw new InvalidArgumentException(
                'Invalid currency code.'
            );
        }
    }

    public function matches(
        int $expectedAmount,
        string $expectedCurrency,
        int $receivedAmount,
        string $receivedCurrency
    ): bool {
        try {
            $this->validate($expectedAmount, $expectedCurrency);
            $this->validate($receivedAmount, $receivedCurrency);
        } catch (InvalidArgumentException) {
            return false;
        }

        return $expectedAmount === $receivedAmount
            && $expectedCurrency === $receivedCurrency;
    }

    public function refundable(
        int $captured,
        int $alreadyRefunded,
        int $requested
    ): bool {
        return $captured > 0
            && $alreadyRefunded >= 0
            && $alreadyRefunded <= $captured
            && $requested > 0
            && $requested <= ($captured - $alreadyRefunded);
    }
}