<?php

use App\Modules\Identity\Http\Controllers\AccountLifecycleController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')
    ->name('auth.')
    ->middleware('sensitive.no-cache')
    ->group(function () {

        Route::get('/email/verify/{publicId}/{hash}', [
            AccountLifecycleController::class,
            'verifyEmail',
        ])
            ->middleware([
                'signed',
                'throttle:10,1',
            ])
            ->name('email.verify');

        Route::middleware([
            'stateful.session',
            'guest:web',
        ])->group(function () {

            Route::post('/email/resend', [
                AccountLifecycleController::class,
                'resendVerification',
            ])
                ->middleware('throttle:3,1')
                ->name('email.resend');

            Route::post('/forgot-password', [
                AccountLifecycleController::class,
                'forgotPassword',
            ])
                ->middleware('throttle:3,1')
                ->name('password.forgot');

            Route::post('/reset-password', [
                AccountLifecycleController::class,
                'resetPassword',
            ])
                ->middleware('throttle:5,1')
                ->block(60, 10)
                ->name('password.reset');
        });

        Route::post('/change-password', [
            AccountLifecycleController::class,
            'changePassword',
        ])
            ->middleware([
                'stateful.session',
                'auth:web',
                'session.security',
                'account.active',
                'throttle:5,1',
            ])
            ->block(60, 10)
            ->name('password.change');
    });