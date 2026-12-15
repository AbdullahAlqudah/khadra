<?php

use App\Modules\Identity\Http\Controllers\Admin\UserManagementController;
use App\Modules\Identity\Http\Controllers\Admin\RoleManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:admin|super_admin',
    ])
    ->group(function () {

        Route::get('/users', [
            UserManagementController::class,
            'index',
        ])
            ->middleware(['permission:users.view', 'throttle:60,1'])
            ->name('users.index');

        Route::get('/users/{publicId}', [
            UserManagementController::class,
            'show',
        ])
            ->whereUlid('publicId')
            ->middleware(['permission:users.view', 'throttle:60,1'])
            ->name('users.show');

        Route::patch('/users/{publicId}/status', [
            UserManagementController::class,
            'updateStatus',
        ])
            ->whereUlid('publicId')
            ->middleware([
                'permission:users.view',
                'permission:users.update',
                'throttle:10,1',
            ])
            ->block(60, 10)
            ->name('users.status');

        Route::get('/roles', [
            RoleManagementController::class,
            'index',
        ])
            ->middleware(['permission:roles.view', 'throttle:60,1'])
            ->name('roles.index');

        Route::get('/permissions', [
            RoleManagementController::class,
            'permissions',
        ])
            ->middleware(['permission:permissions.view', 'throttle:60,1'])
            ->name('permissions.index');

        Route::middleware([
            'role:super_admin',
            'throttle:10,1',
        ])->group(function () {

            Route::put('/roles/{roleName}/permissions', [
                RoleManagementController::class,
                'updatePermissions',
            ])
                ->middleware('permission:roles.update')
                ->block(60, 10)
                ->name('roles.permissions');

            Route::patch('/users/{publicId}/admin-role', [
                RoleManagementController::class,
                'assignAdmin',
            ])
                ->whereUlid('publicId')
                ->middleware('permission:users.update')
                ->block(60, 10)
                ->name('users.admin-role');
        });
    });