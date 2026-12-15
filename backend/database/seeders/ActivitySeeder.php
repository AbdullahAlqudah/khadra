<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ActivitySeeder extends Seeder
{
    public function run(): void
    {
        $activities = [
            ['supplier', 'مورد', 'Supplier'],
            ['nursery', 'مشتل', 'Nursery'],
            ['service_provider', 'مقدم خدمات زراعية', 'Agricultural Service Provider'],
            ['marketplace_seller', 'بائع في السوق الإلكتروني', 'Marketplace Seller'],
            ['agricultural_expert', 'خبير زراعي', 'Agricultural Expert'],
        ];

        foreach ($activities as [$code, $ar, $en]) {
            DB::table('activities')->insertOrIgnore([
                'code' => $code,
                'name_ar' => $ar,
                'name_en' => $en,
                'requires_verification' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}