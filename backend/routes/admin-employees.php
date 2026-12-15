
<?php

use App\Modules\Workforce\Http\Controllers\Admin\AdminEmployeeController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/workforce/employees')
    ->name('admin.workforce.employees.')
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

        Route::get('/', [
            AdminEmployeeController::class,
            'index',
        ])->name('index');

        Route::post('/', [
            AdminEmployeeController::class,
            'store',
        ])
            ->middleware('throttle:10,1')
            ->block(60, 10)
            ->name('store');

        Route::get('/{organizationPublicId}/{publicId}', [
            AdminEmployeeController::class,
            'show',
        ])->whereUlid('organizationPublicId')
          ->whereUlid('publicId')
          ->name('show');

        Route::put('/{organizationPublicId}/{publicId}', [
            AdminEmployeeController::class,
            'update',
        ])
            ->whereUlid('organizationPublicId')
            ->whereUlid('publicId')
            ->middleware('throttle:20,1')
            ->block(60, 10)
            ->name('update');

        Route::patch(
            '/{organizationPublicId}/{publicId}/status',
            [
                AdminEmployeeController::class,
                'changeStatus',
            ]
        )
            ->whereUlid('organizationPublicId')
            ->whereUlid('publicId')
            ->middleware('throttle:10,1')
            ->block(60, 10)
            ->name('status');
    });
