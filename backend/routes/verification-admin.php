<?php

use App\Modules\Identity\Verification\Http\Controllers\VerificationAdminController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/verification')
    ->name('admin.verification.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'role:admin|super_admin',
        'admin.2fa',
        'permission:verifications.view',
    ])
    ->group(function () {

        Route::get('/requests', [
            VerificationAdminController::class,
            'index',
        ])
            ->middleware('throttle:60,1,verification-admin-1')
            ->name('requests.index');

        Route::get('/requests/{publicId}', [
            VerificationAdminController::class,
            'show',
        ])
            ->middleware('throttle:60,1,verification-admin-2')
            ->name('requests.show');

        Route::post('/requests/{publicId}/claim', [
            VerificationAdminController::class,
            'claim',
        ])
            ->middleware([
                'permission:verifications.approve',
                'throttle:20,1,verification-admin-3',
            ])
            ->block(60, 10)
            ->name('requests.claim');

        Route::post('/requests/{publicId}/decision', [
            VerificationAdminController::class,
            'decide',
        ])
            ->middleware([
                'permission:verifications.approve',
                'throttle:20,1,verification-admin-4',
            ])
            ->block(60, 10)
            ->name('requests.decision');
    });