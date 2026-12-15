<?php

use Illuminate\Support\Facades\Route;
use App\Shared\Http\Controllers\Reference\CountryController;

Route::prefix('reference')
    ->name('reference.')
    ->group(function () {
        Route::get('/countries', [
            CountryController::class,
            'index',
        ])->name('countries');
    });