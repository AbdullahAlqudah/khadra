<?php

namespace App\Modules\Finance\Payments;

use App\Modules\Finance\Payments\Data\PaymentMoney;

final class PaymentVerificationPolicy
{
    public static function matches(
        PaymentMoney $expected,
        PaymentMoney $verified,
        string $expectedReference,
        string $verifiedReference,
        string $status,
        bool $providerAuthenticated
    ): bool {
        return $providerAuthenticated
            && $status === 'captured'
            && $expectedReference !== ''
            && hash_equals(
                $expectedReference,
                $verifiedReference
            )
            && $expected->equals($verified);
    }
}