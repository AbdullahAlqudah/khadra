<?php

namespace App\Modules\Finance\Payments\Contracts;

use App\Modules\Finance\Payments\Data\PaymentRequest;

interface PaymentGateway
{
    public function code(): string;

    public function initiate(PaymentRequest $request): array;

    public function verify(string $providerReference): array;

    public function refund(
        string $providerReference,
        string $amountMinor,
        string $idempotencyKey
    ): array;
}