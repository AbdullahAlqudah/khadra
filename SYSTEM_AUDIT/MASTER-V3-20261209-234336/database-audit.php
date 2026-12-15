<?php

require getcwd().'/vendor/autoload.php';

$app = require getcwd().'/bootstrap/app.php';

$app->make(
    Illuminate\Contracts\Console\Kernel::class
)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function output($title, $data): void
{
    echo "\n=== ".$title." ===\n";

    echo json_encode(
        $data,
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE |
        JSON_INVALID_UTF8_SUBSTITUTE
    )."\n";
}

function columns(string $table, array $wanted): array
{
    return array_values(array_intersect(
        Schema::getColumnListing($table),
        $wanted
    ));
}

function safeRows(string $table, array $wanted): void
{
    if (!Schema::hasTable($table)) {
        output($table, ['exists' => false]);
        return;
    }

    $selected = columns($table, $wanted);

    if (!$selected) {
        return;
    }

    $query = DB::table($table)->select($selected);

    if (in_array('id', $selected, true)) {
        $query->orderBy('id');
    }

    output($table.' safe records', [
        'total' => DB::table($table)->count(),
        'rows' => $query->limit(500)->get(),
    ]);
}

function distribution(
    string $table,
    string $column
): void {
    if (
        !Schema::hasTable($table) ||
        !Schema::hasColumn($table, $column)
    ) {
        return;
    }

    output($table.'.'.$column, DB::table($table)
        ->select($column, DB::raw('COUNT(*) AS total'))
        ->groupBy($column)
        ->get());
}

output('Database information', [
    'database' => DB::connection()->getDatabaseName(),
    'driver' => DB::connection()->getDriverName(),
    'environment' => app()->environment(),
    'debug_enabled' => config('app.debug'),
    'mail_transport' => config('mail.default'),
    'queue_driver' => config('queue.default'),
    'cache_driver' => config('cache.default'),
    'session_driver' => config('session.driver'),
]);

$tables = Schema::getTables();

foreach ($tables as $table) {
    $name = $table['name'];

    try {
        output('SCHEMA '.$name, [
            'columns' => Schema::getColumns($name),
            'indexes' => Schema::getIndexes($name),
            'foreign_keys' => Schema::getForeignKeys($name),
            'row_count' => DB::table($name)->count(),
        ]);
    } catch (Throwable $e) {
        output('SCHEMA ERROR '.$name, [
            'message' => $e->getMessage(),
        ]);
    }
}

safeRows('users', [
    'id',
    'status',
    'account_type',
    'email_verified_at',
    'created_at',
    'updated_at',
]);

safeRows('roles', [
    'id',
    'name',
    'guard_name',
]);

safeRows('permissions', [
    'id',
    'name',
    'guard_name',
]);

safeRows('model_has_roles', [
    'role_id',
    'model_id',
    'model_type',
]);

safeRows('role_has_permissions', [
    'role_id',
    'permission_id',
]);

safeRows('partners', [
    'id',
    'user_id',
    'organization_id',
    'partner_type',
    'status',
    'verification_status',
    'verified_at',
    'created_at',
    'updated_at',
]);

safeRows('organizations', [
    'id',
    'owner_id',
    'user_id',
    'organization_type',
    'status',
    'verification_status',
    'verified_at',
    'deleted_at',
    'created_at',
    'updated_at',
]);

safeRows('activities', [
    'id',
    'code',
    'is_active',
]);

safeRows('partner_activities', [
    'id',
    'partner_id',
    'activity_id',
    'status',
    'approval_status',
    'verification_status',
    'license_expires_at',
    'suspended_at',
    'created_at',
    'updated_at',
]);

safeRows('organization_members', [
    'id',
    'organization_id',
    'user_id',
    'role',
    'status',
    'is_active',
]);

safeRows('organization_memberships', [
    'id',
    'organization_id',
    'user_id',
    'role',
    'status',
    'is_active',
]);

safeRows('customers', [
    'id',
    'user_id',
    'organization_id',
    'customer_type',
    'status',
]);

safeRows('employees', [
    'id',
    'user_id',
    'organization_id',
    'status',
    'employment_status',
]);

safeRows('supplier_profiles', [
    'id',
    'partner_id',
    'organization_id',
    'partner_activity_id',
    'status',
    'verification_status',
    'is_active',
]);

safeRows('verification_requests', [
    'id',
    'user_id',
    'partner_id',
    'organization_id',
    'partner_activity_id',
    'request_type',
    'verification_type',
    'status',
    'submitted_at',
    'reviewed_at',
    'created_at',
    'updated_at',
]);

safeRows('verification_documents', [
    'id',
    'verification_request_id',
    'media_file_id',
    'document_type',
    'status',
    'created_at',
    'updated_at',
]);

safeRows('media_files', [
    'id',
    'visibility',
    'status',
    'scan_status',
    'created_at',
    'updated_at',
]);

if (
    Schema::hasTable('users') &&
    Schema::hasTable('model_has_roles') &&
    Schema::hasTable('roles')
) {
    output('ACCOUNT ROLE MATRIX',
        DB::table('users as u')
            ->leftJoin(
                'model_has_roles as mr',
                'mr.model_id',
                '=',
                'u.id'
            )
            ->leftJoin(
                'roles as r',
                'r.id',
                '=',
                'mr.role_id'
            )
            ->select(
                'r.name as role',
                'mr.model_type',
                'u.status',
                DB::raw(
                    'COUNT(DISTINCT u.id) AS accounts'
                )
            )
            ->groupBy(
                'r.name',
                'mr.model_type',
                'u.status'
            )
            ->get()
    );
}

$businessTables = [
    'users',
    'partners',
    'organizations',
    'partner_activities',
    'verification_requests',
    'verification_documents',
    'media_files',
    'customers',
    'employees',
    'supplier_profiles',
    'products',
    'product_variants',
    'seller_listings',
    'warehouses',
    'inventory_items',
    'stock_balances',
    'stock_reservations',
    'stock_movements',
    'purchase_orders',
    'purchase_order_lines',
    'procurement_requests',
    'supplier_quotations',
    'marketplace_orders',
    'marketplace_payment_attempts',
    'marketplace_shipments',
    'marketplace_returns',
    'marketplace_settlements',
    'marketplace_journal_entries',
    'wallets',
    'wallet_transactions',
    'subscriptions',
    'invoices',
    'equipment_rentals',
    'service_bookings',
    'appointments',
    'support_tickets',
    'projects',
    'employee_compensations',
    'notifications',
    'jobs',
    'failed_jobs',
];

foreach ($businessTables as $table) {
    if (!Schema::hasTable($table)) {
        continue;
    }

    foreach ([
        'status',
        'verification_status',
        'approval_status',
        'scan_status',
        'payment_status',
        'is_active',
    ] as $column) {
        distribution($table, $column);
    }
}

if (
    Schema::hasTable('partners') &&
    Schema::hasTable('organizations') &&
    Schema::hasColumn('partners', 'organization_id')
) {
    output('PARTNER ORGANIZATION STATUS COMPARISON',
        DB::table('partners as p')
            ->leftJoin(
                'organizations as o',
                'o.id',
                '=',
                'p.organization_id'
            )
            ->select([
                'p.id as partner_id',
                'p.organization_id',
                'p.status as partner_status',
                'p.verification_status as partner_verification',
                'o.status as organization_status',
                'o.verification_status as organization_verification',
            ])
            ->limit(500)
            ->get()
    );
}

if (
    Schema::hasTable('partner_activities') &&
    Schema::hasTable('activities')
) {
    output('ACTIVITY APPROVAL MATRIX',
        DB::table('partner_activities as pa')
            ->join(
                'activities as a',
                'a.id',
                '=',
                'pa.activity_id'
            )
            ->select([
                'a.code',
                'pa.status',
                'pa.approval_status',
                'pa.verification_status',
                DB::raw('COUNT(*) AS total'),
            ])
            ->groupBy(
                'a.code',
                'pa.status',
                'pa.approval_status',
                'pa.verification_status'
            )
            ->get()
    );
}

if (Schema::hasTable('failed_jobs')) {
    output('FAILED QUEUE JOB COUNT', [
        'total' => DB::table('failed_jobs')->count(),
    ]);
}

echo "\nDATABASE AUDIT COMPLETED\n";