<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class JordanGovernorateSeeder extends Seeder
{
    public function run(): void
    {
        $countryId = DB::table('countries')
            ->where('iso2', 'JO')
            ->value('id');

        if (!$countryId) {
            throw new RuntimeException('Jordan must be seeded first.');
        }

        $governorates = [
            ['JO-AM', 'العاصمة', 'Amman'],
            ['JO-IR', 'إربد', 'Irbid'],
            ['JO-AJ', 'عجلون', 'Ajloun'],
            ['JO-JA', 'جرش', 'Jerash'],
            ['JO-MA', 'المفرق', 'Mafraq'],
            ['JO-BA', 'البلقاء', 'Balqa'],
            ['JO-AZ', 'الزرقاء', 'Zarqa'],
            ['JO-MD', 'مادبا', 'Madaba'],
            ['JO-KA', 'الكرك', 'Karak'],
            ['JO-AT', 'الطفيلة', 'Tafilah'],
            ['JO-MN', 'معان', 'Maan'],
            ['JO-AQ', 'العقبة', 'Aqaba'],
        ];

        foreach ($governorates as [$code, $ar, $en]) {
            DB::table('governorates')->insertOrIgnore([
                'country_id' => $countryId,
                'code' => $code,
                'name_ar' => $ar,
                'name_en' => $en,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}