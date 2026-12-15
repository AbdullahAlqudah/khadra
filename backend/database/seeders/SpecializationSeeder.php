<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SpecializationSeeder extends Seeder
{
    public function run(): void
    {
        $specializations = [
            ['agricultural_engineering', 'الهندسة الزراعية', 'Agricultural Engineering'],
            ['plant_production', 'الإنتاج النباتي', 'Plant Production'],
            ['plant_protection', 'وقاية النبات', 'Plant Protection'],
            ['plant_pathology', 'أمراض النباتات', 'Plant Pathology'],
            ['soil_science', 'علوم التربة', 'Soil Science'],
            ['irrigation', 'الري وإدارة المياه', 'Irrigation and Water Management'],
            ['horticulture', 'البستنة', 'Horticulture'],
            ['landscaping', 'تصميم وتنسيق الحدائق', 'Landscaping'],
            ['forestry', 'الغابات والتشجير', 'Forestry'],
            ['organic_farming', 'الزراعة العضوية', 'Organic Farming'],
            ['fertilization', 'التسميد وتغذية النبات', 'Plant Nutrition'],
            ['pest_management', 'إدارة الآفات الزراعية', 'Pest Management'],
            ['nursery_management', 'إدارة المشاتل', 'Nursery Management'],
            ['greenhouse_farming', 'الزراعة المحمية', 'Greenhouse Farming'],
            ['hydroponics', 'الزراعة المائية', 'Hydroponics'],
            ['fruit_production', 'إنتاج الأشجار المثمرة', 'Fruit Production'],
            ['vegetable_production', 'إنتاج الخضراوات', 'Vegetable Production'],
            ['sustainable_agriculture', 'الزراعة المستدامة', 'Sustainable Agriculture'],
            ['agricultural_economics', 'الاقتصاد الزراعي', 'Agricultural Economics'],
            ['precision_agriculture', 'الزراعة الدقيقة', 'Precision Agriculture'],
        ];

        foreach ($specializations as [$code, $ar, $en]) {
            DB::table('specializations')->insertOrIgnore([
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