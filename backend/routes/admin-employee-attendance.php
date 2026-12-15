<?php

use App\Modules\Workforce\Http\Controllers\Admin\AdminAttendanceController;
use Illuminate\Support\Facades\Route;

Route::prefix(
    'admin/workforce/organizations/{organizationPublicId}/employees/{employeePublicId}/attendance'
)
    ->name('admin.workforce.employee-attendance.')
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
    ->whereUlid('organizationPublicId')
    ->whereUlid('employeePublicId')
    ->group(function () {

        Route::get(
            '/',
            [AdminAttendanceController::class, 'index']
        )->name('index');

        Route::get(
            '/{attendanceId}',
            [AdminAttendanceController::class, 'show']
        )
            ->whereNumber('attendanceId')
            ->name('show');

        Route::post(
            '/check-in',
            [AdminAttendanceController::class, 'checkIn']
        )
            ->middleware('throttle:10,1')
            ->block(10, 10)
            ->name('check-in');

        Route::post(
            '/{attendanceId}/check-out',
            [AdminAttendanceController::class, 'checkOut']
        )
            ->whereNumber('attendanceId')
            ->middleware('throttle:10,1')
            ->block(10, 10)
            ->name('check-out');

        Route::post(
            '/{attendanceId}/approve',
            [AdminAttendanceController::class, 'approve']
        )
            ->whereNumber('attendanceId')
            ->middleware('throttle:10,1')
            ->block(10, 10)
            ->name('approve');

        Route::post(
            '/{attendanceId}/reject',
            [AdminAttendanceController::class, 'reject']
        )
            ->whereNumber('attendanceId')
            ->middleware('throttle:10,1')
            ->block(10, 10)
            ->name('reject');
    });
