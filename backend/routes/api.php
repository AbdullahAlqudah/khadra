<?php

use Illuminate\Support\Facades\Route;
use App\Shared\Http\Controllers\HealthController;

Route::prefix('v1')
    ->name('api.v1.')
    ->group(function () {

        Route::get('/health', HealthController::class)
            ->middleware('throttle:60,1')
            ->name('health');

    });