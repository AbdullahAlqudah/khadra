<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Modules\Inventory\Services\StockService;
use Spatie\Permission\PermissionRegistrar;
use RuntimeException;

class KhadraBusinessDemoSeeder extends Seeder
{
    private function ensure(
        string $table,
        array $identity,
        array $attributes = []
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

        if (Schema::hasColumn($table, 'created_at')) {
            $data['created_at'] = now();
        }

        if (Schema::hasColumn($table, 'updated_at')) {
            $data['updated_at'] = now();
        }

        return DB::table($table)->insertGetId($data);
    }

    private function createUser(
        string $email,
        string $name,
        string $password,
        array $roles
    ): int {
        $model = config('auth.providers.users.model');

        $existing = DB::table('users')
            ->where('email', $email)
            ->first();

        if ($existing) {
            $user = $model::findOrFail($existing->id);

            if (
                $user->hasRole('customer') ||
                DB::table('customers')
                    ->where('user_id', $existing->id)
                    ->exists()
            ) {
                throw new RuntimeException(
                    "Customer account cannot become a provider: {$email}"
                );
            }

            if ($user->getRoleNames()->diff($roles)->isNotEmpty()) {
                throw new RuntimeException(
                    "Unexpected existing roles: {$email}"
                );
            }
        }

        if (in_array('customer', $roles, true)) {
            throw new RuntimeException(
                'Business demo accounts cannot have customer role.'
            );
        }

        $id = $this->ensure('users', [
            'email' => $email,
        ], [
            'name' => $name,
            'password' => Hash::make($password),
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $user = $model::findOrFail($id);

        foreach ($roles as $role) {
            $user->assignRole($role);
        }

        return $id;
    }

    private function member(
        int $organization,
        int $user,
        string $role = 'member'
    ): int {
        return $this->ensure('organization_members', [
            'organization_id' => $organization,
            'user_id' => $user,
        ], [
            'membership_role' => $role,
            'status' => 'active',
            'joined_at' => now(),
        ]);
    }

    private function activity(
        int $partner,
        string $code
    ): int {
        $activity = DB::table('activities')
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if (!$activity) {
            throw new RuntimeException("Missing activity: {$code}");
        }

        return $this->ensure('partner_activities', [
            'partner_id' => $partner,
            'activity_id' => $activity->id,
        ], [
            'status' => 'inactive',
            'verification_status' => 'unverified',
            'approval_status' => 'pending',
        ]);
    }

    private function expert(int $user): void
    {
        $this->ensure('expert_profiles', [
            'user_id' => $user,
        ], [
            'professional_title_ar' => 'مستشار زراعي تجريبي',
            'professional_title_en' => 'Demo Agricultural Consultant',
            'bio_ar' => 'حساب تجريبي لاختبار الاستشارات الزراعية.',
            'bio_en' => 'Demo account for agricultural consultation testing.',
            'years_of_experience' => 5,
            'offers_online_consultations' => true,
        ]);
    }

    private function assertCustomerIsolation(): void
    {
        $mixed = DB::table('model_has_roles as mr')
            ->join('roles as r', 'r.id', '=', 'mr.role_id')
            ->where('r.name', 'customer')
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('model_has_roles as other')
                    ->whereColumn('other.model_id', 'mr.model_id')
                    ->whereColumn('other.model_type', 'mr.model_type')
                    ->whereColumn('other.role_id', '!=', 'mr.role_id');
            })
            ->count();

        if ($mixed > 0) {
            throw new RuntimeException(
                "Found {$mixed} customer accounts with additional roles."
            );
        }
    }

    public function run(): void
    {
        if (
            !app()->environment('local') ||
            DB::connection()->getDatabaseName() !== 'khadra'
        ) {
            throw new RuntimeException('Local demo database only.');
        }

        $password = getenv('KHADRA_DEMO_PASSWORD');

        if (
            !$password ||
            strlen($password) < 12 ||
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password) ||
            !preg_match('/[^a-zA-Z0-9]/', $password)
        ) {
            throw new RuntimeException('Invalid demo password.');
        }

        $this->assertCustomerIsolation();

        $country = DB::table('countries')
            ->where('iso2', 'JO')
            ->where('is_active', true)
            ->first();

        $currency = DB::table('currencies')
            ->where('code', 'JOD')
            ->where('is_active', true)
            ->first();

        $platformIds = DB::table('departments')
            ->distinct()
            ->pluck('organization_id');

        if (
            !$country ||
            !$currency ||
            $platformIds->count() !== 1
        ) {
            throw new RuntimeException('Reference data is ambiguous.');
        }

        $platformId = (int) $platformIds->first();

        $actor = DB::table('users')
            ->where('email', 'admin@khadra.test')
            ->first();

        if (!$actor) {
            throw new RuntimeException('Administrator not found.');
        }

        DB::transaction(function () use (
            $password,
            $country,
            $currency,
            $platformId,
            $actor
        ) {
            $sellers = [];

            $names = [
                'مشتل الزيتونة',
                'مشتل الربيع الأخضر',
                'مشتل جبال عجلون',
                'مشتل الياسمين',
                'مشتل وادي الأردن',
                'مشتل البستان',
                'مشتل جذور',
                'مشتل حدائق الشمال',
                'شركة السنابل الزراعية',
                'شركة الأرض الخضراء',
                'شركة الري الحديث',
                'شركة البذور العربية',
                'شركة التربة الخصبة',
                'شركة الحقول الزراعية',
                'شركة أدوات المزارع',
                'شركة الأغصان',
                'شركة الواحة الزراعية',
                'شركة نمو الزراعية',
            ];

            foreach ($names as $index => $name) {
                $number = $index + 1;
                $suffix = sprintf('%03d', $number);

                $roles = ['partner'];

                if ($number <= 3) {
                    $roles[] = 'agricultural_expert';
                }

                $user = $this->createUser(
                    "demo.partner{$suffix}@khadra.test",
                    $name . ' - تجريبي',
                    $password,
                    $roles
                );

                $organization = $this->ensure(
                    'organizations',
                    [
                        'business_email' =>
                            "demo.business{$suffix}@khadra.test",
                    ],
                    [
                        'legal_name' => $name . ' - تجريبي',
                        'commercial_name' => $name . ' - تجريبي',
                        'country_id' => $country->id,
                        'organization_kind' => 'company',
                        'status' => 'pending',
                        'verification_status' => 'unverified',
                    ]
                );

                $this->member(
                    $organization,
                    $user,
                    'owner'
                );

                $partner = $this->ensure('partners', [
                    'partner_number' => "DEMO-P-{$suffix}",
                ], [
                    'organization_id' => $organization,
                    'partner_type' => 'organization',
                    'status' => 'pending',
                    'verification_status' => 'unverified',
                ]);

                $activity = $this->activity(
                    $partner,
                    $number <= 8 ? 'nursery' : 'supplier'
                );

                if ($number <= 8) {
                    $this->ensure('nursery_profiles', [
                        'partner_activity_id' => $activity,
                    ]);
                } else {
                    $this->ensure('supplier_profiles', [
                        'partner_activity_id' => $activity,
                    ], [
                        'supplier_type' => 'local',
                        'supports_wholesale' => true,
                        'provides_delivery' => true,
                    ]);
                }

                $sellerActivity = $this->activity(
                    $partner,
                    'marketplace_seller'
                );

                if ($number <= 3) {
                    $this->expert($user);
                }

                $warehouse = $this->ensure('warehouses', [
                    'organization_id' => $organization,
                    'code' => "DEMO-W-{$suffix}",
                ], [
                    'name_ar' => 'المستودع الرئيسي',
                    'name_en' => 'Main Warehouse',
                    'is_active' => true,
                ]);

                $sellers[] = [
                    'organization' => $organization,
                    'warehouse' => $warehouse,
                    'activity' => $sellerActivity,
                ];
            }

            // Independent agricultural experts.
            for ($i = 1; $i <= 2; $i++) {
                $user = $this->createUser(
                    "demo.expert{$i}@khadra.test",
                    "Demo Agricultural Expert {$i}",
                    $password,
                    ['agricultural_expert']
                );

                $this->expert($user);
            }

            // Inventory and marketplace listings.
            $variants = DB::table('product_variants')
                ->where('sku', 'like', 'DEMO-KH-%')
                ->orderBy('sku')
                ->get();

            if ($variants->count() !== 100) {
                throw new RuntimeException(
                    'Expected 100 demo product variants.'
                );
            }

            foreach ($variants as $index => $variant) {
                // Plants: nurseries. Supplies and tools: suppliers.
                $sellerIndex = $index < 30 ||
                    ($index >= 40 && $index < 70)
                    ? $index % 8
                    : 8 + ($index % 10);

                $seller = $sellers[$sellerIndex];

                $item = $this->ensure('inventory_items', [
                    'organization_id' => $seller['organization'],
                    'product_variant_id' => $variant->id,
                ], [
                    'is_active' => true,
                ]);

                $balance = $this->ensure('stock_balances', [
                    'organization_id' => $seller['organization'],
                    'warehouse_id' => $seller['warehouse'],
                    'inventory_item_id' => $item,
                ], [
                    'on_hand_milli' => 0,
                    'reserved_milli' => 0,
                ]);

                app(StockService::class)->adjust(
                    $seller['organization'],
                    $balance,
                    (20 + ($index % 81)) * 1000,
                    'demo-initial:' . strtolower($variant->sku),
                    'Initial local demo stock',
                    $actor->id
                );

                $priceFils = 1500 + ($index % 30) * 500;

                $priceMinor = intdiv(
                    $priceFils * (10 ** (int) $currency->decimal_places),
                    1000
                );

                $this->ensure('seller_listings', [
                    'partner_activity_id' => $seller['activity'],
                    'stock_balance_id' => $balance,
                ], [
                    'currency_id' => $currency->id,
                    'unit_price_minor' => $priceMinor,
                    'is_active' => false,
                ]);
            }

            // Staff and their specialized roles.
            $staff = [
                ['employee', 'FIELD_WORKER', 10],
                ['department_manager', 'PRJ_MANAGER', 3],
                ['supervisor', 'FIELD_SUP', 3],
                ['accountant', 'ACCOUNTANT', 2],
                ['quality_inspector', 'QMS_INSPECTOR', 2],
                ['support_agent', 'SUPPORT_AGENT', 3],
            ];

            $counter = 0;

            foreach ($staff as [$role, $positionCode, $count]) {
                $positions = DB::table('positions')
                    ->join(
                        'departments',
                        'departments.id',
                        '=',
                        'positions.department_id'
                    )
                    ->where('departments.organization_id', $platformId)
                    ->where('positions.is_active', true)
                    ->where('positions.code', $positionCode)
                    ->select('positions.id')
                    ->get();

                if ($positions->count() !== 1) {
                    throw new RuntimeException(
                        "Missing or ambiguous position: {$positionCode}"
                    );
                }

                $position = $positions->first();

                for ($i = 1; $i <= $count; $i++) {
                    $counter++;

                    $roles = $role === 'employee'
                        ? ['employee']
                        : ['employee', $role];

                    $user = $this->createUser(
                        "demo.{$role}{$i}@khadra.test",
                        "Demo {$role} {$i}",
                        $password,
                        $roles
                    );

                    $member = $this->member(
                        $platformId,
                        $user
                    );

                    $employee = $this->ensure('employees', [
                        'organization_member_id' => $member,
                    ], [
                        'employee_number' => "DEMO-E-{$counter}",
                        'employment_type' => 'full_time',
                        'hire_date' => now()->toDateString(),
                        'status' => 'active',
                    ]);

                    $this->ensure('employee_assignments', [
                        'employee_id' => $employee,
                        'position_id' => $position->id,
                        'is_primary' => true,
                    ], [
                        'starts_at' => now()->toDateString(),
                        'status' => 'active',
                    ]);
                }
            }

            // Platform administrators.
            for ($i = 1; $i <= 2; $i++) {
                $this->createUser(
                    "demo.admin{$i}@khadra.test",
                    "Demo Administrator {$i}",
                    $password,
                    ['admin']
                );
            }

            $this->assertCustomerIsolation();
        });

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        $this->command->info('KHADRA BUSINESS DEMO READY');

        foreach ([
            'users',
            'customers',
            'organizations',
            'organization_members',
            'partners',
            'partner_activities',
            'nursery_profiles',
            'supplier_profiles',
            'employees',
            'employee_assignments',
            'expert_profiles',
            'warehouses',
            'inventory_items',
            'stock_balances',
            'seller_listings',
        ] as $table) {
            $this->command->line(
                $table . ': ' . DB::table($table)->count()
            );
        }

        $this->command->info(
            'CUSTOMER ROLE ISOLATION PASSED'
        );
    }
}