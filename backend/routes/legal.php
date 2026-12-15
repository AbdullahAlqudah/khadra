<?php

use App\Shared\Http\Controllers\Legal\LegalPolicyController;
use App\Shared\Http\Controllers\Legal\LegalPolicyAdministrationController;
use Illuminate\Support\Facades\Route;

Route::prefix('legal')
    ->name('legal.')
    ->group(function (): void {

        Route::get('/policies', [
            LegalPolicyController::class,
            'index',
        ])
            ->middleware('throttle:60,1')
            ->name('policies.index');

        Route::get('/policies/{code}', [
            LegalPolicyController::class,
            'show',
        ])
            ->where('code', '[a-z][a-z0-9_]*')
            ->middleware('throttle:60,1')
            ->name('policies.show');

        Route::middleware([
            'stateful.session',
            'sensitive.no-cache',
            'auth:web',
            'session.security',
            'account.active',
        ])->group(function (): void {

            Route::get('/consents/pending', [
                LegalPolicyController::class,
                'pending',
            ])
                ->middleware('throttle:60,1')
                ->name('consents.pending');

            Route::get('/consents/history', [
                LegalPolicyController::class,
                'history',
            ])
                ->middleware('throttle:60,1')
                ->name('consents.history');

            Route::post('/consents/{publicId}', [
                LegalPolicyController::class,
                'record',
            ])
                ->whereUlid('publicId')
                ->middleware('throttle:20,1')
                ->block(60, 10)
                ->name('consents.record');
        });
    });

Route::prefix('admin/legal-policies')
    ->name('admin.legal-policies.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'role:super_admin',
        'admin.2fa',
    ])
    ->group(function (): void {

        Route::get('/', [
            LegalPolicyAdministrationController::class,
            'index',
        ])
            ->middleware('throttle:60,1')
            ->name('index');

        Route::post('/', [
            LegalPolicyAdministrationController::class,
            'store',
        ])
            ->middleware('throttle:10,1')
            ->block(60, 10)
            ->name('store');

        Route::get('/{code}', [
            LegalPolicyAdministrationController::class,
            'show',
        ])
            ->where('code', '[a-z][a-z0-9_]*')
            ->middleware('throttle:60,1')
            ->name('show');

        Route::post('/versions/{publicId}/publish', [
            LegalPolicyAdministrationController::class,
            'publish',
        ])
            ->whereUlid('publicId')
            ->middleware('throttle:5,1')
            ->block(60, 10)
            ->name('publish');
    });