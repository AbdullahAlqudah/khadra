<?php

use App\Modules\Workforce\Http\Controllers\Admin\AdminEmployeeDocumentController;
use Illuminate\Support\Facades\Route;

Route::prefix(
    'admin/workforce/organizations/{organizationPublicId}/employees/{employeePublicId}/documents'
)
    ->name('admin.workforce.employee-documents.')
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
            [AdminEmployeeDocumentController::class, 'index']
        )->name('index');

        Route::post(
            '/',
            [AdminEmployeeDocumentController::class, 'store']
        )
            ->middleware('throttle:10,1')
            ->block(60, 10)
            ->name('store');

        Route::get(
            '/{documentId}',
            [AdminEmployeeDocumentController::class, 'show']
        )
            ->whereNumber('documentId')
            ->name('show');

        Route::put(
            '/{documentId}',
            [AdminEmployeeDocumentController::class, 'update']
        )
            ->whereNumber('documentId')
            ->middleware('throttle:20,1')
            ->block(60, 10)
            ->name('update');

        Route::get(
            '/{documentId}/download',
            [AdminEmployeeDocumentController::class, 'download']
        )
            ->whereNumber('documentId')
            ->name('download');
    });
