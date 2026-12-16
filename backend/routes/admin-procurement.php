<?php

use App\Modules\Procurement\Http\Controllers\AdminProcurementController;
use Illuminate\Support\Facades\Route;
use App\Modules\Procurement\Http\Controllers\AdminProcurementFinanceController;
use App\Modules\Procurement\Http\Controllers\AdminProcurementPlanningController;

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
        Route::get('/payables/{payable}', [
            AdminProcurementFinanceController::class, 'show',
        ])->whereUlid('payable')
            ->middleware('permission:procurement.view')
            ->name('payables.show');

        Route::post('/payables/{payable}/payments', [
            AdminProcurementFinanceController::class, 'submit',
        ])->whereUlid('payable')
            ->middleware([
                'permission:procurement.create',
                'throttle:10,1,procurement-payment:',
            ])->name('payments.store');

        Route::post('/payables/{payable}/payments/{payment}/reject', [
            AdminProcurementFinanceController::class, 'reject',
        ])->whereUlid('payable')
            ->whereUlid('payment')
            ->middleware([
                'permission:procurement.approve',
                'throttle:10,1,procurement-review:',
            ])->name('payments.reject');

        Route::post('/payables/{payable}/payments/{payment}/confirm-external', [
            AdminProcurementFinanceController::class, 'confirmExternal',
        ])->whereUlid('payable')
            ->whereUlid('payment')
            ->middleware([
                'permission:procurement.view',
                'permission:procurement.approve',
                'throttle:10,1,procurement-review:',
            ])->name('payments.confirm-external');

        Route::get('/payment-review-queue', [
            AdminProcurementFinanceController::class, 'reviewQueue',
        ])->middleware([
            'permission:procurement.view',
            'permission:procurement.approve',
        ])->name('payments.review-queue');

        Route::post('/orders/{purchaseOrder}/synchronize-payable', [
            AdminProcurementFinanceController::class, 'synchronize',
        ])->whereUlid('purchaseOrder')
            ->middleware([
                'permission:procurement.approve',
                'throttle:10,1,procurement-payable:',
            ])->name('payables.synchronize');

        Route::get('/financial-reconciliation', [
            AdminProcurementFinanceController::class, 'reconciliation',
        ])->middleware([
            'permission:procurement.view',
            'throttle:5,1,procurement-reconciliation:',
        ])->name('financial-reconciliation');

        Route::get('/supplier-product-options', [AdminProcurementController::class, 'supplierProductOptions'])
            ->middleware('permission:procurement.create')
            ->name('supplier-products.options');

        Route::get('/reorder-policies', [
            AdminProcurementPlanningController::class, 'policies',
        ])->middleware([
            'permission:procurement.view',
            'permission:procurement.create',
            'permission:inventory.view',
        ])->name('reorder-policies.index');

        Route::post('/reorder-policies', [
            AdminProcurementPlanningController::class, 'savePolicy',
        ])->middleware([
            'permission:procurement.view',
            'permission:procurement.create',
            'permission:procurement.approve',
            'permission:inventory.view',
            'permission:inventory.update',
            'throttle:10,1,procurement-policy:',
        ])->name('reorder-policies.store');

        Route::get('/replenishment-plan', [
            AdminProcurementPlanningController::class, 'plan',
        ])->middleware([
            'permission:procurement.view',
            'permission:procurement.create',
            'permission:inventory.view',
        ])->name('replenishment.plan');

        Route::post('/replenishment-drafts', [
            AdminProcurementPlanningController::class, 'createDraft',
        ])->middleware([
            'permission:procurement.view',
            'permission:procurement.create',
            'permission:inventory.view',
            'throttle:10,1,procurement-write:',
        ])->name('replenishment.store');

        Route::get('/operations-overview', [
            \App\Modules\Procurement\Http\Controllers\AdminProcurementOperationsController::class,
            'overview',
        ])->middleware([
            'permission:organizations.view',
            'permission:procurement.view',
        ])->name('operations.overview');

        Route::get('/operations-queue', [
            \App\Modules\Procurement\Http\Controllers\AdminProcurementOperationsController::class,
            'queue',
        ])->middleware([
            'permission:organizations.view',
            'permission:procurement.view',
        ])->name('operations.queue');

        Route::get('/operations-policies', [
            \App\Modules\Procurement\Http\Controllers\AdminProcurementOperationsController::class,
            'policies',
        ])->middleware([
            'permission:organizations.view',
            'permission:procurement.view',
            'permission:procurement.create',
            'permission:inventory.view',
        ])->name('operations.policies');

        Route::get('/supplier-performance', [
            AdminProcurementPlanningController::class, 'performance',
        ])->middleware('permission:procurement.view')
            ->name('supplier-performance');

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

        Route::get('/quality-claims', [
            \App\Modules\Procurement\Http\Controllers\AdminProcurementQualityClaimController::class,
            'index',
        ])->middleware('permission:procurement.view')
            ->name('quality-claims.index');

        Route::post('/quality-claims', [
            \App\Modules\Procurement\Http\Controllers\AdminProcurementQualityClaimController::class,
            'store',
        ])->middleware([
            'permission:procurement.view',
            'permission:procurement.create',
            'throttle:10,1,procurement-claims:',
        ])->name('quality-claims.store');

        Route::post('/quality-claims/{claim}/close', [
            \App\Modules\Procurement\Http\Controllers\AdminProcurementQualityClaimController::class,
            'close',
        ])->whereUlid('claim')->middleware([
            'permission:procurement.view',
            'permission:procurement.approve',
            'throttle:10,1,procurement-claim-review:',
        ])->name('quality-claims.close');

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
