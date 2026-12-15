<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PositionSeeder extends Seeder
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

        $positions = [
            'EXEC' => [
                ['CEO', 'المدير التنفيذي', 'Chief Executive Officer', true],
                ['COO', 'مدير العمليات', 'Chief Operating Officer', true],
            ],
            'HR' => [
                ['HR_MANAGER', 'مدير الموارد البشرية', 'HR Manager', true],
                ['HR_OFFICER', 'مسؤول الموارد البشرية', 'HR Officer', false],
            ],
            'FIN' => [
                ['FIN_MANAGER', 'المدير المالي', 'Finance Manager', true],
                ['ACCOUNTANT', 'محاسب', 'Accountant', false],
            ],
            'AGR' => [
                ['AGR_MANAGER', 'مدير القسم الزراعي', 'Agriculture Manager', true],
                ['AGR_ENGINEER', 'مهندس زراعي', 'Agricultural Engineer', false],
                ['AGR_EXPERT', 'خبير زراعي', 'Agricultural Expert', false],
            ],
            'NUR' => [
                ['NUR_MANAGER', 'مدير المشتل', 'Nursery Manager', true],
                ['NUR_TECH', 'فني مشتل', 'Nursery Technician', false],
            ],
            'PRC' => [
                ['PRC_MANAGER', 'مدير المشتريات', 'Procurement Manager', true],
                ['PRC_OFFICER', 'مسؤول مشتريات', 'Procurement Officer', false],
            ],
            'INV' => [
                ['INV_MANAGER', 'مدير المخزون', 'Inventory Manager', true],
                ['STOREKEEPER', 'أمين مستودع', 'Storekeeper', false],
            ],
            'COM' => [
                ['COM_MANAGER', 'مدير التجارة', 'Commerce Manager', true],
                ['SALES_OFFICER', 'مسؤول مبيعات', 'Sales Officer', false],
            ],
            'SRV' => [
                ['SRV_MANAGER', 'مدير الخدمات', 'Service Manager', true],
                ['SRV_TECH', 'فني خدمات زراعية', 'Service Technician', false],
            ],
            'PRJ' => [
                ['PRJ_MANAGER', 'مدير مشاريع', 'Project Manager', true],
                ['FIELD_SUP', 'مشرف ميداني', 'Field Supervisor', true],
                ['FIELD_WORKER', 'عامل ميداني', 'Field Worker', false],
            ],
            'LOG' => [
                ['LOG_MANAGER', 'مدير الخدمات اللوجستية', 'Logistics Manager', true],
                ['DRIVER', 'سائق', 'Driver', false],
            ],
            'QMS' => [
                ['QMS_MANAGER', 'مدير الجودة', 'Quality Manager', true],
                ['QMS_INSPECTOR', 'مفتش جودة', 'Quality Inspector', false],
            ],
            'CRM' => [
                ['CRM_MANAGER', 'مدير علاقات العملاء', 'CRM Manager', true],
                ['SUPPORT_AGENT', 'موظف خدمة عملاء', 'Support Agent', false],
                ['MARKETING_OFFICER', 'مسؤول تسويق', 'Marketing Officer', false],
            ],
            'IT' => [
                ['IT_MANAGER', 'مدير التكنولوجيا', 'IT Manager', true],
                ['DEVELOPER', 'مطور برمجيات', 'Software Developer', false],
                ['AI_SPECIALIST', 'مختص ذكاء اصطناعي', 'AI Specialist', false],
            ],
        ];

        foreach ($positions as $departmentCode => $items) {
            $departmentId = DB::table('departments')
                ->where('organization_id', $organizationId)
                ->where('code', $departmentCode)
                ->value('id');

            if (!$departmentId) {
                throw new RuntimeException(
                    "Department {$departmentCode} not found."
                );
            }

            foreach ($items as [$code, $ar, $en, $managerial]) {
                DB::table('positions')->insertOrIgnore([
                    'public_id' => (string) Str::ulid(),
                    'department_id' => $departmentId,
                    'code' => $code,
                    'title_ar' => $ar,
                    'title_en' => $en,
                    'is_managerial' => $managerial,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}