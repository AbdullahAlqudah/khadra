<?php

use App\Modules\Workforce\Http\Controllers\Admin\AdminEmployeeCompensationController;
use Illuminate\Support\Facades\Route;

Route::prefix(
    'admin/workforce/organizations/{organizationPublicId}/employees/{employeePublicId}/compensations'
)
    ->name('admin.workforce.employee-compensations.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:admin|super_admin',
        'throttle:60,1',
    ])
    ->where([
        'organizationPublicId' => '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}',
        'employeePublicId' => '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}',
    ])
    ->group(function () {

        Route::get(
            '/',
            [AdminEmployeeCompensationController::class, 'index']
        )->name('index');

        Route::get(
            '/{compensationId}',
            [AdminEmployeeCompensationController::class, 'show']
        )
            ->whereNumber('compensationId')
            ->name('show');

        Route::post(
            '/',
            [AdminEmployeeCompensationController::class, 'store']
        )
            ->middleware('throttle:10,1')
            ->block(10, 10)
            ->name('store');

        Route::put(
            '/{compensationId}',
            [AdminEmployeeCompensationController::class, 'update']
        )
            ->whereNumber('compensationId')
            ->middleware('throttle:20,1')
            ->block(10, 10)
            ->name('update');

        Route::post(
            '/{compensationId}/approve',
            [AdminEmployeeCompensationController::class, 'approve']
        )
            ->whereNumber('compensationId')
            ->middleware('throttle:10,1')
            ->block(10, 10)
            ->name('approve');
    });
