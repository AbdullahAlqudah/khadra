<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $organizationId = DB::table('organizations')
            ->where('public_id', '01KHADRA000000000000000001')
            ->whereNull('deleted_at')
            ->value('id');

        if (!$organizationId) {
            throw new RuntimeException('KHADRA organization not found.');
        }

        $departments = [
            ['EXEC', 'الإدارة التنفيذية', 'Executive Management'],
            ['HR', 'الموارد البشرية', 'Human Resources'],
            ['FIN', 'المالية والمحاسبة', 'Finance and Accounting'],
            ['AGR', 'الزراعة والمعرفة الزراعية', 'Agriculture and Knowledge'],
            ['NUR', 'المشاتل والإنتاج', 'Nursery and Production'],
            ['PRC', 'المشتريات', 'Procurement'],
            ['INV', 'المخزون والمستودعات', 'Inventory and Warehousing'],
            ['COM', 'التجارة والمبيعات', 'Commerce and Sales'],
            ['SRV', 'الخدمات الزراعية', 'Agricultural Services'],
            ['PRJ', 'المشاريع والعمليات الميدانية', 'Projects and Field Operations'],
            ['LOG', 'النقل والخدمات اللوجستية', 'Logistics and Fleet'],
            ['QMS', 'الجودة والامتثال', 'Quality and Compliance'],
            ['CRM', 'خدمة العملاء والتسويق', 'Customer Relations and Marketing'],
            ['IT', 'التكنولوجيا والذكاء الاصطناعي', 'Technology and AI'],
        ];

        foreach ($departments as [$code, $ar, $en]) {
            DB::table('departments')->insertOrIgnore([
                'public_id' => (string) Str::ulid(),
                'organization_id' => $organizationId,
                'parent_id' => null,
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