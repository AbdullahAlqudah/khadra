<?php

use App\Modules\Organizations\Http\Controllers\OrganizationActivationController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/organizations')
    ->name('admin.organizations.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'role:admin|super_admin',
        'admin.2fa',
        'permission:organizations.view',
    ])
    ->group(function (): void {

        Route::post('/{publicId}/activate', [
            OrganizationActivationController::class,
            'activate',
        ])
            ->whereUlid('publicId')
            ->middleware([
                'permission:organizations.approve',
                'throttle:10,1',
            ])
            ->block(60, 10)
            ->name('activate');
    });