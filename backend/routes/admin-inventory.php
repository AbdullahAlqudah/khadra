<?php

use App\Modules\Inventory\Http\Controllers\AdminInventoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/inventory/organizations/{organization:public_id}')->name('admin.inventory.')
    ->whereUlid('organization')->middleware([
        'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security',
        'account.active', 'admin.2fa', 'role:admin|super_admin', 'throttle:60,1',
    ])->group(function (): void {
        Route::get('/transfers', [
            \App\Modules\Inventory\Http\Controllers\StockTransferController::class,
            'index'
        ])->middleware('permission:inventory.view')
            ->name('transfers.index');

        Route::post('/transfers', [
            \App\Modules\Inventory\Http\Controllers\StockTransferController::class,
            'store'
        ])->middleware([
            'permission:inventory.update',
            'throttle:10,1,inventory-write:'
        ])->name('transfers.store');

        Route::get('/balances', [AdminInventoryController::class, 'index'])
            ->middleware('permission:inventory.view')->name('balances.index');
        Route::post('/warehouses', [AdminInventoryController::class, 'storeWarehouse'])
            ->middleware(['permission:warehouses.create', 'throttle:10,1,inventory-write:'])->name('warehouses.store');
        Route::post('/balances', [AdminInventoryController::class, 'storeBalance'])
            ->middleware(['permission:inventory.create', 'throttle:10,1,inventory-write:'])->name('balances.store');
        Route::post('/balances/{balance}/adjustments', [AdminInventoryController::class, 'adjust'])
            ->whereNumber('balance')->middleware(['permission:inventory.update', 'throttle:10,1,inventory-write:'])->name('balances.adjust');
    });

