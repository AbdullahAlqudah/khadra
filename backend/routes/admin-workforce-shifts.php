<?php
use App\Modules\Workforce\Http\Controllers\Admin\AdminShiftController;
use Illuminate\Support\Facades\Route;

Route::prefix(
    'admin/workforce/organizations/{organizationPublicId}/shifts'
)
    ->name('admin.workforce.shifts.')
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
    ->group(function () {

        Route::get(
            '/',
            [AdminShiftController::class, 'index']
        )->name('index');

        Route::get(
            '/{shiftId}',
            [AdminShiftController::class, 'show']
        )
            ->whereNumber('shiftId')
            ->name('show');

        Route::post(
            '/',
            [AdminShiftController::class, 'store']
        )
            ->middleware('throttle:10,1')
            ->block(10, 10)
            ->name('store');

        Route::put(
            '/{shiftId}',
            [AdminShiftController::class, 'update']
        )
            ->whereNumber('shiftId')
            ->middleware('throttle:20,1')
            ->block(10, 10)
            ->name('update');

        Route::patch(
            '/{shiftId}/status',
            [AdminShiftController::class, 'changeStatus']
        )
            ->whereNumber('shiftId')
            ->middleware('throttle:10,1')
            ->block(10, 10)
            ->name('status');
    });
