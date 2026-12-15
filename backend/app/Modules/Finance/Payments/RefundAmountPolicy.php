<?php

namespace App\Modules\Finance\Payments;

final class RefundAmountPolicy
{
    public static function allows(
        string $captured,
        string $alreadyRefunded,
        string $requested
    ): bool {
        foreach ([
            $captured,
            $alreadyRefunded,
            $requested,
        ] as $amount) {
            if (!preg_match(
                '/^(0|[1-9]\d{0,14})$/D',
                $amount
            )) {
                return false;
            }
        }

        $total = (int) $captured;
        $refunded = (int) $alreadyRefunded;
        $refund = (int) $requested;

        return $total > 0
            && $refund > 0
            && $refunded <= $total
            && $refund <= ($total - $refunded);
    }
}