<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        DB::transaction(function () {

            $guard = 'web';

            $modules = [
                'users',
                'roles',
                'permissions',
                'customers',
                'organizations',
                'partners',
                'activities',
                'verifications',
                'employees',
                'departments',
                'positions',
                'teams',
                'shifts',
                'attendance',
                'schedules',
                'work_logs',
                'compensations',
                'agriculture',
                'knowledge',
                'recommendations',
                'plant_health',
                'consultations',
                'products',
                'categories',
                'marketplace',
                'orders',
                'inventory',
                'warehouses',
                'procurement',
                'suppliers',
                'nursery',
                'services',
                'appointments',
                'projects',
                'tasks',
                'finance',
                'payments',
                'invoices',
                'expenses',
                'logistics',
                'fleet',
                'equipment',
                'quality',
                'warranties',
                'crm',
                'support',
                'garden',
                'trees',
                'care_plans',
                'subscriptions',
                'contracts',
                'initiatives',
                'ai',
                'content',
                'reports',
                'approvals',
                'settings',
                'audit_logs',
                'security_events',
                'media',
                
            ];

            $actions = [
                'view',
                'create',
                'update',
                'delete',
                'approve',
                'export',
            ];

            foreach ($modules as $module) {
                foreach ($actions as $action) {
                    Permission::findOrCreate(
                        "{$module}.{$action}",
                        $guard
                    );
                }
            }

            $permissions = [
                'dashboard.admin',
                'dashboard.customer',
                'dashboard.partner',
                'dashboard.employee',
                'profile.view',
                'profile.update',
                'account.manage_security',
            ];

            foreach ($permissions as $permission) {
                Permission::findOrCreate(
                    $permission,
                    $guard
                );
            }

            $roles = [
                'super_admin',
                'admin',
                'customer',
                'partner',
                'employee',
                'department_manager',
                'supervisor',
                'agricultural_expert',
                'accountant',
                'quality_inspector',
                'support_agent',
            ];

            foreach ($roles as $role) {
                Role::findOrCreate($role, $guard);
            }

            $commonPermissions = [
                'profile.view',
                'profile.update',
                'account.manage_security',
            ];

            $rolePermissions = [

                'admin' => [
                    'dashboard.admin',
                ],

                'customer' => [
                    'dashboard.customer',
                ],

                'partner' => [
                    'dashboard.partner',
                ],

                'employee' => [
                    'dashboard.employee',
                ],

                'department_manager' => [
                    'dashboard.employee',
                ],

                'supervisor' => [
                    'dashboard.employee',
                ],

                'agricultural_expert' => [],

                'accountant' => [
                    'dashboard.employee',
                ],

                'quality_inspector' => [
                    'dashboard.employee',
                ],

                'support_agent' => [
                    'dashboard.employee',
                ],
            ];

            foreach ($rolePermissions as $role => $items) {

                Role::findByName($role, $guard)
                    ->givePermissionTo(
                        array_merge(
                            $commonPermissions,
                            $items
                        )
                    );
            }

            Role::findByName('super_admin', $guard)
                ->givePermissionTo(
                    Permission::where('guard_name', $guard)
                        ->get()
                );
        });

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();
    }
}