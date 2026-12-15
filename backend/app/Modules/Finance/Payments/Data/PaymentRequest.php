<?php

namespace App\Modules\Finance\Payments\Data;

use InvalidArgumentException;

final readonly class PaymentRequest
{
    public function __construct(
        public string $reference,
        public string $purpose,
        public PaymentMoney $money,
        public string $idempotencyKey
    ) {
        if (!preg_match(
            '/^[A-Za-z0-9_-]{1,100}$/D',
            $reference
        )) {
            throw new InvalidArgumentException(
                'Invalid payment reference.'
            );
        }

        if (!in_array($purpose, [
            'marketplace_order',
            'subscription',
            'wallet_funding',
            'equipment_rental',
            'service_booking',
        ], true)) {
            throw new InvalidArgumentException(
                'Unsupported payment purpose.'
            );
        }

        if (!preg_match(
            '/^[A-Za-z0-9_-]{16,100}$/D',
            $idempotencyKey
        )) {
            throw new InvalidArgumentException(
                'Invalid idempotency key.'
            );
        }
    }

    public function fingerprint(): string
    {
        return hash('sha256', json_encode([
            'reference' => $this->reference,
            'purpose' => $this->purpose,
            'minor' => $this->money->minor,
            'currency' => $this->money->currency,
            'precision' => $this->money->precision,
        ], JSON_THROW_ON_ERROR));
    }
}