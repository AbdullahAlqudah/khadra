<?php
use App\Modules\Workforce\Http\Controllers\Admin\AdminEmployeeScheduleController;
use Illuminate\Support\Facades\Route;

Route::prefix(
    'admin/workforce/organizations/{organizationPublicId}/employees/{employeePublicId}/schedules'
)
    ->name('admin.workforce.employee-schedules.')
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
            [AdminEmployeeScheduleController::class, 'index']
        )->name('index');

        Route::get(
            '/{scheduleId}',
            [AdminEmployeeScheduleController::class, 'show']
        )
            ->whereNumber('scheduleId')
            ->name('show');

        Route::post(
            '/',
            [AdminEmployeeScheduleController::class, 'store']
        )
            ->middleware('throttle:10,1')
            ->block(10, 10)
            ->name('store');

        Route::put(
            '/{scheduleId}',
            [AdminEmployeeScheduleController::class, 'update']
        )
            ->whereNumber('scheduleId')
            ->middleware('throttle:20,1')
            ->block(10, 10)
            ->name('update');

        Route::post(
            '/{scheduleId}/cancel',
            [AdminEmployeeScheduleController::class, 'cancel']
        )
            ->whereNumber('scheduleId')
            ->middleware('throttle:10,1')
            ->block(10, 10)
            ->name('cancel');
    });
