<?php

use App\Modules\Procurement\Http\Controllers\AdminProcurementController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/procurement/organizations/{organization}')
    ->name('admin.procurement.')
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
        Route::get('/options', [AdminProcurementController::class, 'options'])
            ->middleware('permission:procurement.create')->name('options');

        Route::get('/requests', [
            AdminProcurementController::class, 'requests',
        ])->middleware('permission:procurement.view')
            ->name('requests.index');

        Route::get('/requests/{purchaseRequest}', [
            AdminProcurementController::class, 'showRequest',
        ])->whereUlid('purchaseRequest')
            ->middleware('permission:procurement.view')
            ->name('requests.show');

        Route::post('/requests', [
            AdminProcurementController::class, 'createRequest',
        ])->middleware([
            'permission:procurement.create',
            'throttle:10,1,procurement-write:',
        ])->name('requests.store');

        Route::post('/requests/{purchaseRequest}/submit', [
            AdminProcurementController::class, 'submitRequest',
        ])->whereUlid('purchaseRequest')
            ->middleware([
                'permission:procurement.update',
                'throttle:10,1,procurement-write:',
            ])->name('requests.submit');

        Route::post('/requests/{purchaseRequest}/decision', [
            AdminProcurementController::class, 'decideRequest',
        ])->whereUlid('purchaseRequest')
            ->middleware([
                'permission:procurement.approve',
                'throttle:10,1,procurement-write:',
            ])->name('requests.decision');

        Route::post('/requests/{purchaseRequest}/cancel', [
            AdminProcurementController::class, 'cancelRequest',
        ])->whereUlid('purchaseRequest')
            ->middleware([
                'permission:procurement.update',
                'throttle:10,1,procurement-write:',
            ])->name('requests.cancel');

        Route::get('/orders', [
            AdminProcurementController::class, 'orders',
        ])->middleware('permission:procurement.view')
            ->name('orders.index');

        Route::get('/orders/{purchaseOrder}', [
            AdminProcurementController::class, 'showOrder',
        ])->whereUlid('purchaseOrder')
            ->middleware('permission:procurement.view')
            ->name('orders.show');

        Route::post('/orders', [
            AdminProcurementController::class, 'createOrder',
        ])->middleware([
            'permission:procurement.create',
            'throttle:10,1,procurement-write:',
        ])->name('orders.store');

        Route::post('/orders/{purchaseOrder}/issue', [
            AdminProcurementController::class, 'issueOrder',
        ])->whereUlid('purchaseOrder')
            ->middleware([
                'permission:procurement.approve',
                'throttle:10,1,procurement-write:',
            ])->name('orders.issue');

        Route::post('/orders/{purchaseOrder}/cancel', [
            AdminProcurementController::class, 'cancelOrder',
        ])->whereUlid('purchaseOrder')
            ->middleware([
                'permission:procurement.update',
                'throttle:10,1,procurement-write:',
            ])->name('orders.cancel');

        Route::get('/receipts', [
            AdminProcurementController::class, 'receipts',
        ])->middleware('permission:procurement.view')
            ->name('receipts.index');

        Route::get('/receipts/{goodsReceipt}', [
            AdminProcurementController::class, 'showReceipt',
        ])->whereUlid('goodsReceipt')
            ->middleware('permission:procurement.view')
            ->name('receipts.show');

        Route::post('/receipts', [
            AdminProcurementController::class, 'receive',
        ])->middleware([
            'permission:procurement.create',
            'permission:inventory.update',
                'throttle:10,1,procurement-receive:',
        ])->name('receipts.store');
    });
