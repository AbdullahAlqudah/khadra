<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        DB::table('countries')->insertOrIgnore([
            'iso2' => 'JO',
            'iso3' => 'JOR',
            'name_ar' => 'الأردن',
            'name_en' => 'Jordan',
            'phone_code' => '+962',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}