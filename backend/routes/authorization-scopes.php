<?php

use App\Shared\Http\Controllers\Authorization\OrganizationRoleController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/authorization-scopes')
    ->name('admin.authorization-scopes.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'role:super_admin',
        'admin.2fa',
        'permission:roles.view',
    ])
    ->group(function (): void {

        Route::get('/roles', [
            OrganizationRoleController::class,
            'available',
        ])
            ->middleware('throttle:60,1')
            ->name('roles');

        Route::get('/{organizationPublicId}', [
            OrganizationRoleController::class,
            'index',
        ])
            ->whereUlid('organizationPublicId')
            ->middleware('throttle:60,1')
            ->name('index');

        Route::post('/{organizationPublicId}', [
            OrganizationRoleController::class,
            'grant',
        ])
            ->whereUlid('organizationPublicId')
            ->middleware([
                'permission:roles.update',
                'throttle:10,1',
            ])
            ->block(60, 10)
            ->name('grant');

        Route::post(
            '/{organizationPublicId}/{scopePublicId}/revoke',
            [
                OrganizationRoleController::class,
                'revoke',
            ]
        )
            ->whereUlid('organizationPublicId')
            ->whereUlid('scopePublicId')
            ->middleware([
                'permission:roles.update',
                'throttle:10,1',
            ])
            ->block(60, 10)
            ->name('revoke');
    });