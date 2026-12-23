<?php

use App\Modules\Recommendations\Http\Controllers\GrowingAdvisorController;
use Illuminate\Support\Facades\Route;

Route::prefix('agriculture/advisor')
    ->name('agriculture.advisor.')
    ->group(function (): void {

        Route::post('/recommend', [
            GrowingAdvisorController::class,
            'recommend',
        ])->middleware('throttle:10,1,khadra-growing-recommend:')
          ->name('recommend');

        Route::middleware([
            'stateful.session',
            'sensitive.no-cache',
            'auth:web',
            'session.security',
            'account.active',
            'throttle:30,1,khadra-growing-sessions:',
        ])->group(function (): void {

            Route::post('/sessions', [
                GrowingAdvisorController::class,
                'save',
            ])->middleware('throttle:10,1,khadra-growing-save:')
              ->name('sessions.store');

            Route::get('/sessions', [
                GrowingAdvisorController::class,
                'history',
            ])->name('sessions.index');

            Route::get('/sessions/{session}', [
                GrowingAdvisorController::class,
                'show',
            ])->whereUlid('session')
              ->name('sessions.show');
        });
    });