<?php

namespace App\Modules\Finance\Payments\Data;

use InvalidArgumentException;

final readonly class PaymentMoney
{
    public function __construct(
        public string $minor,
        public string $currency,
        public int $precision
    ) {
        if (!preg_match('/^[1-9]\d{0,14}$/D', $minor)) {
            throw new InvalidArgumentException(
                'Payment amount must be a positive integer.'
            );
        }

        if (!preg_match('/^[A-Z]{3}$/D', $currency)) {
            throw new InvalidArgumentException(
                'Invalid currency code.'
            );
        }

        if ($precision < 0 || $precision > 6) {
            throw new InvalidArgumentException(
                'Invalid currency precision.'
            );
        }
    }

    public static function fromDecimal(
        string $amount,
        string $currency,
        int $precision
    ): self {
        if ($precision < 0 || $precision > 6) {
            throw new InvalidArgumentException(
                'Invalid currency precision.'
            );
        }

        if (!preg_match(
            '/^\d{1,15}(?:\.\d{1,6})?$/D',
            $amount
        )) {
            throw new InvalidArgumentException(
                'Invalid decimal amount.'
            );
        }

        $parts = explode('.', $amount, 2);
        $fraction = $parts[1] ?? '';

        if (strlen($fraction) > $precision) {
            throw new InvalidArgumentException(
                'Amount exceeds currency precision.'
            );
        }

        $minor = ltrim(
            $parts[0].str_pad($fraction, $precision, '0'),
            '0'
        );

        return new self(
            $minor === '' ? '0' : $minor,
            $currency,
            $precision
        );
    }

    public function decimal(): string
    {
        if ($this->precision === 0) {
            return $this->minor;
        }

        $value = str_pad(
            $this->minor,
            $this->precision + 1,
            '0',
            STR_PAD_LEFT
        );

        return substr($value, 0, -$this->precision)
            .'.'
            .substr($value, -$this->precision);
    }

    public function equals(self $other): bool
    {
        return $this->minor === $other->minor
            && $this->currency === $other->currency
            && $this->precision === $other->precision;
    }
}