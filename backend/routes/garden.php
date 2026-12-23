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
        'throttle:60,1,khadra-garden-user:',
    ])
    ->group(function (): void {

        Route::get('/dashboard', [GardenController::class, 'dashboard'])
            ->name('dashboard');

        Route::get('/gardens', [GardenController::class, 'index'])
            ->name('gardens.index');

        Route::post('/gardens', [GardenController::class, 'store'])
            ->middleware('throttle:10,1,khadra-garden-create:')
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
                    ->middleware('throttle:10,1,khadra-garden-plant-create:')
                    ->name('plants.store');

                Route::post('/adopt', [GardenController::class, 'adopt'])
                    ->middleware('throttle:8,1,khadra-garden-adopt:')->name('plants.adopt');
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

                Route::get('/care-plan', [GardenController::class, 'carePlan'])->name('care-plan.show');
                Route::post('/care-plan', [GardenController::class, 'createCarePlan'])
                    ->middleware('throttle:8,1,khadra-garden-care-plan:')->name('care-plan.store');
                Route::get('/ai-health-options', [GardenController::class, 'aiHealthOptions'])->name('ai-health.options');
                Route::get('/ai-health-links', [GardenController::class, 'aiHealthLinks'])->name('ai-health.links');
                Route::post('/ai-health', [GardenController::class, 'attachAiHealth'])
                    ->middleware('throttle:8,1,khadra-garden-ai-health:')->name('ai-health.store');

                Route::get('/{resource}', [GardenController::class, 'records'])
                    ->where('resource', 'tasks|growth|health')
                    ->name('records.index');

                Route::post('/{resource}', [GardenController::class, 'storeRecord'])
                    ->where('resource', 'tasks|growth|health')
                    ->middleware('throttle:15,1,khadra-garden-record-create:')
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