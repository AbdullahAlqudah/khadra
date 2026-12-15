
<?php

use App\Modules\Workforce\Http\Controllers\Admin\AdminEmployeeAssignmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/workforce/organizations/{organizationPublicId}/employees/{employeePublicId}/assignments')
    ->name('admin.workforce.employee-assignments.')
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
        'organizationPublicId' => '[0-9A-HJKMNP-TV-Z]{26}',
        'employeePublicId' => '[0-9A-HJKMNP-TV-Z]{26}',
    ])
    ->group(function () {

        Route::get(
            '/',
            [AdminEmployeeAssignmentController::class, 'index']
        )->name('index');

        Route::get(
            '/{assignmentId}',
            [AdminEmployeeAssignmentController::class, 'show']
        )
            ->whereNumber('assignmentId')
            ->name('show');

        Route::middleware('throttle:20,1')
            ->group(function () {

                Route::post(
                    '/',
                    [AdminEmployeeAssignmentController::class, 'store']
                )
                    ->name('store')
                    ->block(10, 10);

                Route::put(
                    '/{assignmentId}',
                    [AdminEmployeeAssignmentController::class, 'update']
                )
                    ->whereNumber('assignmentId')
                    ->name('update')
                    ->block(10, 10);

                Route::patch(
                    '/{assignmentId}/end',
                    [AdminEmployeeAssignmentController::class, 'end']
                )
                    ->whereNumber('assignmentId')
                    ->name('end')
                    ->block(10, 10);
            });
    });
