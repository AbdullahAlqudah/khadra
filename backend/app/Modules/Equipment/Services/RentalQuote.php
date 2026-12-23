<?php

namespace App\Modules\Equipment\Services;

final class RentalQuote
{
    public static function make(string $publicId, string $start, string $end, int $rate, string $currency, int $decimals): array
    {
        $days = RentalRules::days($start, $end);
        $total = RentalRules::total($rate, $days);
        return [
            'rental_days' => $days,
            'daily_rate_minor' => $rate,
            'total_minor' => $total,
            'currency' => $currency,
            'currency_decimals' => $decimals,
            'quote_revision' => hash('sha256', json_encode([$publicId, $start, $end, $rate, $currency, $decimals], JSON_THROW_ON_ERROR)),
        ];
    }
}
