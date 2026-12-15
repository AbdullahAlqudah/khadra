<?php

use App\Modules\Inventory\Http\Controllers\AdvancedInventoryController;
use Illuminate\Support\Facades\Route;

Route::prefix(
    'admin/advanced-inventory/organizations/{organization}'
)
    ->name('admin.advanced-inventory.')
    ->whereUlid('organization')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'throttle:60,1',
    ])
    ->group(function (): void {
        Route::get('/warehouses', [
            AdvancedInventoryController::class, 'warehouses',
        ])->middleware('permission:inventory.view')
            ->name('warehouses.index');

        Route::get('/warehouses/{warehouse}/locations', [
            AdvancedInventoryController::class, 'locations',
        ])->whereNumber('warehouse')
            ->middleware('permission:inventory.view')
            ->name('locations.index');

        Route::post('/warehouses/{warehouse}/locations', [
            AdvancedInventoryController::class, 'storeLocation',
        ])->whereNumber('warehouse')
            ->middleware([
                'permission:warehouses.create',
                'throttle:10,1',
            ])->name('locations.store');

        Route::put('/warehouses/{warehouse}/locations/{location}', [
            AdvancedInventoryController::class, 'updateLocation',
        ])->whereNumber('warehouse')
            ->whereUlid('location')
            ->middleware([
                'permission:warehouses.update',
                'throttle:10,1',
            ])->name('locations.update');

        Route::patch('/warehouses/{warehouse}/locations/{location}/status', [
            AdvancedInventoryController::class, 'locationStatus',
        ])->whereNumber('warehouse')
            ->whereUlid('location')
            ->middleware([
                'permission:warehouses.update',
                'throttle:10,1',
            ])->name('locations.status');

        Route::get('/batches', [
            AdvancedInventoryController::class, 'batches',
        ])->middleware('permission:inventory.view')
            ->name('batches.index');

        Route::prefix('documents/{resource}')
            ->whereIn('resource', [
                'issues',
                'returns',
                'write-offs',
                'reconciliations',
            ])
            ->group(function (): void {
                Route::get('/', [
                    AdvancedInventoryController::class, 'index',
                ])->middleware('permission:inventory.view')
                    ->name('documents.index');

                Route::get('/{document}', [
                    AdvancedInventoryController::class, 'show',
                ])->whereUlid('document')
                    ->middleware('permission:inventory.view')
                    ->name('documents.show');

                Route::post('/', [
                    AdvancedInventoryController::class, 'store',
                ])->middleware([
                    'permission:inventory.create',
                    'throttle:10,1',
                ])->name('documents.store');

                Route::post('/{document}/post', [
                    AdvancedInventoryController::class, 'post',
                ])->whereUlid('document')
                    ->middleware([
                        'permission:inventory.approve',
                        'permission:inventory.update',
                        'throttle:10,1',
                    ])->name('documents.post');

                Route::post('/{document}/cancel', [
                    AdvancedInventoryController::class, 'cancel',
                ])->whereUlid('document')
                    ->middleware([
                        'permission:inventory.update',
                        'throttle:10,1',
                    ])->name('documents.cancel');
            });
    });
