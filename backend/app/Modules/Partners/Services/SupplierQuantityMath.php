<?php

namespace App\Modules\Partners\Services;

use InvalidArgumentException;

final class SupplierQuantityMath
{
    public static function scaled(string $quantity): int
    {
        if (!preg_match(
            '/^\d{1,9}(?:\.\d{1,3})?$/D',
            $quantity
        )) {
            throw new InvalidArgumentException(
                'Invalid supplier quantity.'
            );
        }

        $parts = explode('.', $quantity, 2);

        $whole = (int) $parts[0];

        $fraction = (int) str_pad(
            $parts[1] ?? '',
            3,
            '0'
        );

        return ($whole * 1000) + $fraction;
    }

    public static function format(int $quantity): string
    {
        $negative = $quantity < 0;
        $absolute = abs($quantity);

        return ($negative ? '-' : '')
            . intdiv($absolute, 1000)
            . '.'
            . str_pad(
                (string) ($absolute % 1000),
                3,
                '0',
                STR_PAD_LEFT
            );
    }

    public static function difference(
        string $previous,
        string $current
    ): string {
        return self::format(
            self::scaled($current) - self::scaled($previous)
        );
    }
}