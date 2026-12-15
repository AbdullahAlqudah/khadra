<?php

use App\Modules\Agriculture\Http\Controllers\PublicEncyclopediaController;
use Illuminate\Support\Facades\Route;

Route::prefix('agriculture/encyclopedia')
    ->name('agriculture.encyclopedia.')
    ->middleware('throttle:60,1')
    ->group(function (): void {

        Route::get('/', [
            PublicEncyclopediaController::class, 'index',
        ])->name('index');

        Route::get('/{slug}', [
            PublicEncyclopediaController::class, 'show',
        ])->where('slug', '[a-z0-9-]+')
          ->name('show');
    });
