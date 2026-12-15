<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $currencies = [
            ['JOD', 'دينار أردني', 'Jordanian Dinar', 'JD', 3],
            ['USD', 'دولار أمريكي', 'US Dollar', '$', 2],
            ['EUR', 'يورو', 'Euro', 'EUR', 2],
            ['SAR', 'ريال سعودي', 'Saudi Riyal', 'SAR', 2],
            ['AED', 'درهم إماراتي', 'UAE Dirham', 'AED', 2],
        ];

        foreach ($currencies as [$code, $ar, $en, $symbol, $decimals]) {
            DB::table('currencies')->insertOrIgnore([
                'code' => $code,
                'name_ar' => $ar,
                'name_en' => $en,
                'symbol' => $symbol,
                'decimal_places' => $decimals,
                'is_active' => $code === 'JOD',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}