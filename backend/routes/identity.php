<?php

use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Identity\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')
    ->name('auth.')
    ->middleware([
        'sensitive.no-cache',
        'stateful.session',
    ])
    ->group(function () {

        Route::middleware('guest:web')
            ->group(function () {

                Route::post('/login', [
                    AuthController::class,
                    'login',
                ])
                    ->middleware('throttle:20,1')
                    ->block(60, 10)
                    ->name('login');

                Route::post('/two-factor/challenge', [
                    AuthController::class,
                    'challenge',
                ])
                    ->middleware('throttle:15,1')
                    ->block(60, 10)
                    ->name('two-factor.challenge');
            });

        Route::middleware('auth:web')
            ->group(function () {

                Route::post('/logout', [
                    AuthController::class,
                    'logout',
                ])
                    ->block(60, 10)
                    ->name('logout');

                Route::middleware([
                    'session.security',
                    'account.active',
                ])->group(function () {

                    Route::get('/me', [
                        AuthController::class,
                        'me',
                    ])
                        ->middleware('throttle:60,1')
                        ->name('me');

                    Route::prefix('two-factor')
                        ->name('two-factor.')
                        ->group(function () {

                            Route::get('/status', [
                                TwoFactorController::class,
                                'status',
                            ])
                                ->middleware('throttle:60,1')
                                ->name('status');

                            Route::post('/setup', [
                                TwoFactorController::class,
                                'setup',
                            ])
                                ->middleware('throttle:5,1')
                                ->block(60, 10)
                                ->name('setup');

                            Route::post('/confirm', [
                                TwoFactorController::class,
                                'confirm',
                            ])
                                ->middleware('throttle:5,1')
                                ->block(60, 10)
                                ->name('confirm');

                            Route::post('/recovery-codes', [
                                TwoFactorController::class,
                                'regenerateRecoveryCodes',
                            ])
                                ->middleware('throttle:5,1')
                                ->block(60, 10)
                                ->name('recovery-codes');

                            Route::delete('/', [
                                TwoFactorController::class,
                                'disable',
                            ])
                                ->middleware('throttle:5,1')
                                ->block(60, 10)
                                ->name('disable');
                        });
                });
            });
    });
