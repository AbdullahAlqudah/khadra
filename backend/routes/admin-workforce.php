<?php

use App\Modules\Workforce\Http\Controllers\Admin\WorkforceStructureController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/workforce')
    ->name('admin.workforce.')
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
    ->group(function () {
        Route::get(
            '/{module}',
            [WorkforceStructureController::class, 'index']
        )
            ->whereIn('module', [
                'departments',
                'positions',
                'branches',
            ])
            ->name('index');

        Route::get(
            '/{module}/{publicId}',
            [WorkforceStructureController::class, 'show']
        )
            ->whereIn('module', [
                'departments',
                'positions',
                'branches',
            ])
            ->whereUlid('publicId')
            ->name('show');

        Route::middleware('throttle:20,1')
            ->group(function () {
                Route::post(
                    '/{module}',
                    [WorkforceStructureController::class, 'store']
                )
                    ->whereIn('module', [
                        'departments',
                        'positions',
                        'branches',
                    ])
                    ->name('store')
                    ->block(10, 10);

                Route::put(
                    '/{module}/{publicId}',
                    [WorkforceStructureController::class, 'update']
                )
                    ->whereIn('module', [
                        'departments',
                        'positions',
                        'branches',
                    ])
                    ->whereUlid('publicId')
                    ->name('update')
                    ->block(10, 10);

                Route::patch(
                    '/{module}/{publicId}/status',
                    [
                        WorkforceStructureController::class,
                        'changeStatus',
                    ]
                )
                    ->whereIn('module', [
                        'departments',
                        'positions',
                        'branches',
                    ])
                    ->whereUlid('publicId')
                    ->name('status')
                    ->block(10, 10);
            });
    });