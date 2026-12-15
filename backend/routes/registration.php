<?php

use App\Modules\Identity\Http\Controllers\RegistrationController;
use App\Modules\Identity\Http\Controllers\BusinessRegistrationController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth/register')
    ->name('auth.register.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
    ])
    ->group(function (): void {

        Route::post('/customer', [
            RegistrationController::class,
            'customer',
        ])
            ->middleware([
                'guest:web',
                'throttle:5,1',
            ])
            ->block(60, 10)
            ->name('customer');

        Route::post(
            '/business',
            BusinessRegistrationController::class
        )
            ->middleware([
                'guest:web',
                'throttle:5,1',
            ])
            ->block(60, 10)
            ->name('business');

        Route::post('/partner', [
            RegistrationController::class,
            'partner',
        ])
            ->middleware([
                'auth:web',
                'session.security',
                'account.active',
                'legal.consents',
                'throttle:5,1',
            ])
            ->block(60, 10)
            ->name('partner');
    });