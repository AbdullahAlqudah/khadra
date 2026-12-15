<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        $languages = [
            ['ar', 'العربية', 'Arabic', 'العربية', 'rtl'],
            ['en', 'الإنجليزية', 'English', 'English', 'ltr'],
        ];

        foreach ($languages as [$code, $ar, $en, $native, $direction]) {
            DB::table('languages')->insertOrIgnore([
                'code' => $code,
                'name_ar' => $ar,
                'name_en' => $en,
                'native_name' => $native,
                'direction' => $direction,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}