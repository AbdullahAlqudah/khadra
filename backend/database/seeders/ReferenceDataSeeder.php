<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->call([
                LanguageSeeder::class,
                CurrencySeeder::class,
                CountrySeeder::class,
                JordanGovernorateSeeder::class,
                UnitSeeder::class,
                UnitConversionSeeder::class,
                ActivitySeeder::class,
                SystemSettingSeeder::class,
            ]);
        });
    }
}