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