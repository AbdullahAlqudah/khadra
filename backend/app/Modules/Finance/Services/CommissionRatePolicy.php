<?php

namespace App\Modules\Finance\Services;

use InvalidArgumentException;

final class CommissionRatePolicy
{
    public function validate(int $rate): int
    {
        if ($rate < 0 || $rate > 10000) {
            throw new InvalidArgumentException(
                'Invalid commission rate.'
            );
        }

        return $rate;
    }

    public function calculate(int $amount, int $rate): int
    {
        $this->validate($rate);

        if ($amount < 0) {
            throw new InvalidArgumentException(
                'Invalid commission amount.'
            );
        }

        return intdiv($amount, 10000) * $rate
            + intdiv(($amount % 10000) * $rate + 5000, 10000);
    }
}