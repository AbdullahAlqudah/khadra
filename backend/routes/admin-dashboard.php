<?php

use App\Modules\Reporting\Http\Controllers\AdminDashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->middleware([
        'auth:sanctum',
        'stateful.session',
        'account.active',
        'session.security',
        'sensitive.no-cache',
        'admin.2fa',
        'role:admin|super_admin',
        'permission:dashboard.admin',
        'throttle:60,1',
    ])
    ->group(function () {
        Route::get(
            '/dashboard/overview',
            [AdminDashboardController::class, 'overview']
        )->name('admin.dashboard.overview');
    });
\Illuminate\Support\Facades\Route::get(
    'admin/reports/operational-activity',
    \App\Modules\Reporting\Http\Controllers\OperationalActivityController::class
)->middleware([
    'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security', 'account.active',
    'admin.2fa', 'role:super_admin', 'permission:dashboard.admin',
    'throttle:20,1,khadra-operational-report:',
])->name('admin.reports.operational-activity');
