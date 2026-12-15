<?php

use App\Modules\Identity\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('profile')
    ->name('profile.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
    ])
    ->group(function () {

        Route::get('/', [
            ProfileController::class,
            'show',
        ])
            ->middleware('throttle:60,1')
            ->name('show');

        Route::patch('/', [
            ProfileController::class,
            'update',
        ])
            ->middleware('throttle:10,1')
            ->block(60, 10)
            ->name('update');

        Route::get('/preferences', [
            ProfileController::class,
            'preferences',
        ])
            ->middleware('throttle:60,1')
            ->name('preferences.show');

        Route::patch('/preferences', [
            ProfileController::class,
            'updatePreferences',
        ])
            ->middleware('throttle:20,1')
            ->block(60, 10)
            ->name('preferences.update');

        Route::get('/preference-options', [
            ProfileController::class,
            'preferenceOptions',
        ])
            ->middleware('throttle:60,1')
            ->name('preferences.options');
    });