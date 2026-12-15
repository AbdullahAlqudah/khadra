<?php

namespace App\Modules\Services\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServiceQuotationRules
{
    public function amountIsValid(
        string $amount,
        int $decimalPlaces
    ): bool {
        if ($decimalPlaces < 0 || $decimalPlaces > 3) {
            return false;
        }

        if (!preg_match(
            '/^[0-9]{1,12}(?:\.[0-9]{1,3})?$/D',
            $amount
        )) {
            return false;
        }

        $parts = explode('.', $amount, 2);

        $whole = $parts[0];
        $fraction = $parts[1] ?? '';

        if (
            strlen(rtrim($fraction, '0')) > $decimalPlaces
        ) {
            return false;
        }

        return trim($whole . $fraction, '0') !== '';
    }

    public function validate(
        string $amount,
        string $currencyCode
    ): void {
        $currency = DB::table('currencies')
            ->where('code', $currencyCode)
            ->where('is_active', true)
            ->first();

        if (!$currency) {
            throw ValidationException::withMessages([
                'currency_code' =>
                    'The selected currency is unavailable.',
            ]);
        }

        if (!$this->amountIsValid(
            $amount,
            (int) $currency->decimal_places
        )) {
            throw ValidationException::withMessages([
                'amount' =>
                    'The amount does not match currency precision.',
            ]);
        }
    }
}