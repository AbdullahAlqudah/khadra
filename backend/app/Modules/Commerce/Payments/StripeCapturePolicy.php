<?php

namespace App\Modules\Commerce\Payments;

final class StripeCapturePolicy
{
    public function matches(
        array $intent,
        string $providerId,
        string $attemptPublicId,
        int $amount,
        string $currency,
        bool $liveMode
    ): bool {
        if (
            ($intent['object'] ?? null) !== 'payment_intent'
            || ($intent['id'] ?? null) !== $providerId
            || ($intent['status'] ?? null) !== 'succeeded'
            || ($intent['livemode'] ?? null) !== $liveMode
            || ($intent['metadata']['khadra_attempt'] ?? null)
                !== $attemptPublicId
            || ($intent['amount'] ?? null) !== $amount
            || !is_int($intent['amount_received'] ?? null)
            || !is_string($intent['currency'] ?? null)
        ) {
            return false;
        }

        return (new PaymentAmountPolicy())->matches(
            $amount,
            $currency,
            $intent['amount_received'],
            strtoupper($intent['currency'])
        );
    }
}