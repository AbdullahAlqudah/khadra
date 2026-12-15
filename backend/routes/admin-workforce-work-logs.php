<?php

use App\Modules\Workforce\Http\Controllers\Admin\AdminWorkLogController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/workforce/organizations/{organization:public_id}/employees/{employeePublicId}/work-logs')
    ->name('admin.workforce.work-logs.')
    ->whereUlid(['organization', 'employeePublicId', 'workLog'])
    ->middleware([
        'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security',
        'account.active', 'admin.2fa', 'role:admin|super_admin', 'permission:work_logs.view', 'throttle:60,1',
    ])
    ->group(function (): void {
        Route::get('/', [AdminWorkLogController::class, 'index'])->name('index');
        Route::post('/', [AdminWorkLogController::class, 'save'])
            ->middleware(['permission:work_logs.create', 'throttle:10,1,work-log-write:'])->name('store');
        Route::put('/{workLog}', [AdminWorkLogController::class, 'save'])
            ->middleware(['permission:work_logs.update', 'throttle:10,1,work-log-write:'])->name('update');
        Route::post('/{workLog}/submit', [AdminWorkLogController::class, 'submit'])
            ->middleware(['permission:work_logs.update', 'throttle:10,1,work-log-write:'])->name('submit');
        Route::post('/{workLog}/decision', [AdminWorkLogController::class, 'decide'])
            ->middleware(['permission:work_logs.approve', 'throttle:10,1,work-log-write:'])->name('decision');
    });
