<?php

use App\Modules\Identity\Verification\Http\Controllers\ExpertProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('expert-profile')
    ->name('expert-profile.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
    ])
    ->group(function () {

        Route::get('/', [
            ExpertProfileController::class,
            'show',
        ])
            ->middleware('throttle:60,1')
            ->name('show');

        Route::put('/', [
            ExpertProfileController::class,
            'save',
        ])
            ->middleware('throttle:10,1')
            ->block(60, 10)
            ->name('save');
    });

Route::prefix('public/experts')
    ->name('public.experts.')
    ->middleware('throttle:60,1')
    ->group(function () {
        Route::get('/', [
            \App\Modules\Identity\Verification\Http\Controllers\PublicExpertDirectoryController::class,
            'index',
        ])->name('index');

        Route::get('/specializations', [
            \App\Modules\Identity\Verification\Http\Controllers\PublicExpertDirectoryController::class,
            'specializations',
        ])->name('specializations');

        Route::get('/{publicId}', [
            \App\Modules\Identity\Verification\Http\Controllers\PublicExpertDirectoryController::class,
            'show',
        ])
            ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
            ->name('show');
    });
