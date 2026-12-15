<?php

namespace App\Modules\Finance\Services;

use DomainException;

class InvoiceAmounts
{
    public static function lineTotal(int $price, int $quantity): int
    {
        if ($price < 0 || $quantity < 1) {
            throw new DomainException('Invalid invoice line.');
        }

        if ($price > intdiv(PHP_INT_MAX, $quantity)) {
            throw new DomainException('Invoice amount exceeds supported range.');
        }

        return $price * $quantity;
    }

    public static function add(int $first, int $second): int
    {
        if (
            $first < 0 ||
            $second < 0 ||
            $first > PHP_INT_MAX - $second
        ) {
            throw new DomainException('Invalid invoice total.');
        }

        return $first + $second;
    }

    public static function remaining(int $total, int $credited): int
    {
        if ($total < 0 || $credited < 0 || $credited > $total) {
            throw new DomainException('Credit exceeds invoice total.');
        }

        return $total - $credited;
    }
}