<?php

use App\Modules\Garden\Http\Controllers\GardenController;
use Illuminate\Support\Facades\Route;

Route::prefix('garden')
    ->name('garden.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'throttle:60,1',
    ])
    ->group(function (): void {

        Route::get('/dashboard', [GardenController::class, 'dashboard'])
            ->name('dashboard');

        Route::get('/gardens', [GardenController::class, 'index'])
            ->name('gardens.index');

        Route::post('/gardens', [GardenController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('gardens.store');

        Route::prefix('gardens/{garden}')
            ->whereUlid('garden')
            ->group(function (): void {
                Route::get('/', [GardenController::class, 'show'])
                    ->name('gardens.show');

                Route::put('/', [GardenController::class, 'update'])
                    ->name('gardens.update');

                Route::post('/archive', [GardenController::class, 'archive'])
                    ->name('gardens.archive');

                Route::get('/plants', [GardenController::class, 'plants'])
                    ->name('plants.index');

                Route::post('/plants', [GardenController::class, 'storePlant'])
                    ->middleware('throttle:10,1')
                    ->name('plants.store');
            });

        Route::prefix('plants/{plant}')
            ->whereUlid('plant')
            ->group(function (): void {

                Route::get('/', [GardenController::class, 'showPlant'])
                    ->name('plants.show');

                Route::put('/', [GardenController::class, 'updatePlant'])
                    ->name('plants.update');

                Route::post('/archive', [GardenController::class, 'archivePlant'])
                    ->name('plants.archive');

                Route::get('/{resource}', [GardenController::class, 'records'])
                    ->where('resource', 'tasks|growth|health')
                    ->name('records.index');

                Route::post('/{resource}', [GardenController::class, 'storeRecord'])
                    ->where('resource', 'tasks|growth|health')
                    ->middleware('throttle:15,1')
                    ->name('records.store');

                Route::post('/tasks/{record}/complete', [
                    GardenController::class, 'completeTask',
                ])->whereUlid('record')->name('tasks.complete');

                Route::post('/tasks/{record}/cancel', [
                    GardenController::class, 'cancelTask',
                ])->whereUlid('record')->name('tasks.cancel');

                Route::post('/health/{record}/resolve', [
                    GardenController::class, 'resolveHealth',
                ])->whereUlid('record')->name('health.resolve');
            });
    });