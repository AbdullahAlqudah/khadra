<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class KhadraServicesDemoSeeder extends Seeder
{
    private function ensure(
        string $table,
        array $identity,
        array $attributes
    ): int {
        $existing = DB::table($table)
            ->where($identity)
            ->first();

        if ($existing) {
            return (int) $existing->id;
        }

        $data = array_merge($identity, $attributes);

        if (Schema::hasColumn($table, 'public_id')) {
            $data['public_id'] = (string) Str::ulid();
        }

        $data['created_at'] = now();
        $data['updated_at'] = now();

        return DB::table($table)->insertGetId($data);
    }

    public function run(): void
    {
        if (
            !app()->environment('local')
            || DB::connection()->getDatabaseName() !== 'khadra'
        ) {
            throw new RuntimeException(
                'Local Khadra database required.'
            );
        }

        $services = [
            ['تصميم الحدائق', 'Garden Design', 'landscaping'],
            ['تنسيق الحدائق', 'Garden Landscaping', 'landscaping'],
            ['صيانة الحدائق', 'Garden Maintenance', 'maintenance'],
            ['تقليم الأشجار', 'Tree Pruning', 'maintenance'],
            ['تركيب الري بالتنقيط', 'Drip Irrigation Installation', 'irrigation'],
            ['صيانة أنظمة الري', 'Irrigation Maintenance', 'irrigation'],
            ['تحليل التربة', 'Soil Analysis', 'soil'],
            ['تحسين التربة', 'Soil Improvement', 'soil'],
            ['زراعة الأشجار', 'Tree Planting', 'planting'],
            ['زراعة المسطحات الخضراء', 'Lawn Installation', 'planting'],
            ['تجهيز البيوت البلاستيكية', 'Greenhouse Setup', 'installation'],
            ['صيانة البيوت البلاستيكية', 'Greenhouse Maintenance', 'maintenance'],
            ['تشخيص أمراض النباتات', 'Plant Disease Assessment', 'plant_health'],
            ['الإدارة المتكاملة للآفات', 'Integrated Pest Management', 'plant_health'],
            ['تسميد الحدائق', 'Garden Fertilization', 'maintenance'],
            ['إنشاء الحدائق المنزلية', 'Home Garden Setup', 'landscaping'],
            ['تجهيز المزارع', 'Farm Preparation', 'installation'],
            ['استصلاح الأراضي', 'Land Rehabilitation', 'soil'],
            ['صيانة الأشجار المثمرة', 'Fruit Tree Care', 'maintenance'],
            ['تجهيز الحدائق العمودية', 'Vertical Garden Installation', 'installation'],
        ];

        $equipment = [
            ['جرار زراعي', 'Agricultural Tractor', 'tractor', 60],
            ['آلة حراثة', 'Soil Tiller', 'tiller', 25],
            ['آلة قص العشب', 'Lawn Mower', 'mower', 15],
            ['مرش زراعي', 'Agricultural Sprayer', 'sprayer', 12],
            ['مضخة مياه', 'Water Pump', 'pump', 15],
            ['حفار زراعي', 'Agricultural Excavator', 'excavator', 90],
            ['آلة تقليم', 'Pruning Machine', 'pruning', 15],
            ['آلة فرم الأغصان', 'Wood Chipper', 'chipper', 30],
            ['آلة بذر', 'Seed Drill', 'seeder', 35],
            ['آلة توزيع السماد', 'Fertilizer Spreader', 'spreader', 20],
            ['خزان مياه متنقل', 'Mobile Water Tank', 'tank', 25],
            ['آلة حصاد', 'Harvesting Machine', 'harvester', 80],
            ['آلة تسوية التربة', 'Land Leveler', 'leveler', 40],
            ['مولد كهربائي', 'Power Generator', 'generator', 20],
            ['مقطورة زراعية', 'Agricultural Trailer', 'trailer', 25],
        ];

        DB::transaction(function () use ($services, $equipment) {
            $partners = DB::table('partners as p')
                ->join(
                    'organizations as o',
                    'o.id',
                    '=',
                    'p.organization_id'
                )
                ->whereBetween(
                    'p.partner_number',
                    ['DEMO-P-009', 'DEMO-P-013']
                )
                ->where('o.business_email', 'like', 'demo.business%@khadra.test')
                ->orderBy('p.partner_number')
                ->get([
                    'p.id',
                    'p.organization_id',
                ]);

            if ($partners->count() !== 5) {
                throw new RuntimeException(
                    'Expected five existing demo organizations.'
                );
            }

            $activityId = DB::table('activities')
                ->where('code', 'service_provider')
                ->where('is_active', true)
                ->value('id');

            $currency = DB::table('currencies')
                ->where('code', 'JOD')
                ->where('is_active', true)
                ->first();

            if (!$activityId || !$currency) {
                throw new RuntimeException(
                    'Required reference data is missing.'
                );
            }

            foreach ($partners as $partner) {
                $partnerActivityId = $this->ensure(
                    'partner_activities',
                    [
                        'partner_id' => $partner->id,
                        'activity_id' => $activityId,
                    ],
                    [
                        'status' => 'inactive',
                        'verification_status' => 'unverified',
                        'approval_status' => 'pending',
                    ]
                );

                $this->ensure(
                    'service_provider_profiles',
                    [
                        'partner_activity_id' => $partnerActivityId,
                    ],
                    [
                        'description_ar' => 'مقدم خدمات زراعية تجريبي',
                        'description_en' => 'Demo agricultural service provider',
                        'years_of_experience' => 5,
                        'provides_on_site_services' => true,
                        'provides_remote_services' => false,
                        'supports_maintenance_contracts' => true,
                        'supports_custom_quotations' => true,
                        'supports_emergency_services' => false,
                    ]
                );
            }

            foreach ($services as $index => $service) {
                $organization = $partners[$index % 5];

                $this->ensure(
                    'agricultural_services',
                    [
                        'organization_id' => $organization->organization_id,
                        'name_en' => $service[1],
                    ],
                    [
                        'name_ar' => $service[0],
                        'description_ar' => 'خدمة زراعية تجريبية لأغراض اختبار النظام.',
                        'description_en' => 'Demo agricultural service for local testing.',
                        'service_type' => $service[2],
                        'is_active' => false,
                    ]
                );
            }

            foreach ($equipment as $index => $item) {
                $organization = $partners[$index % 5];

                $this->ensure(
                    'agricultural_equipment',
                    [
                        'organization_id' => $organization->organization_id,
                        'code' => sprintf('DEMO-EQ-%03d', $index + 1),
                    ],
                    [
                        'currency_id' => $currency->id,
                        'name_ar' => $item[0],
                        'name_en' => $item[1],
                        'equipment_type' => $item[2],
                        'daily_rate_minor' => $item[3] * (10 ** $currency->decimal_places),
                        'status' => 'available',
                        'is_rentable' => false,
                    ]
                );
            }
        }, 3);

        $this->command->info('KHADRA SERVICES DEMO READY');

        foreach ([
            'users',
            'customers',
            'partners',
            'partner_activities',
            'service_provider_profiles',
            'agricultural_services',
            'agricultural_equipment',
        ] as $table) {
            $this->command->info(
                $table . ': ' . DB::table($table)->count()
            );
        }
    }
}