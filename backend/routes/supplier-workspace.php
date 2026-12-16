<?php

use App\Modules\Partners\Http\Controllers\SupplierProductController;
use Illuminate\Support\Facades\Route;
use App\Modules\Partners\Http\Controllers\SupplierProcurementController;

Route::prefix('supplier-workspace')
    ->name('supplier-workspace.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
    ])
    ->group(function () {
        Route::middleware('throttle:60,1,supplier-read')
            ->group(function () {
                Route::get('/products', [
                    SupplierProductController::class, 'index',
                ])->name('products.index');

                Route::get('/references', [
                    SupplierProductController::class, 'references',
                ])->name('references');

                Route::get('/purchase-orders', [
                    SupplierProcurementController::class, 'index',
                ])->name('purchase-orders.index');

                Route::get('/purchase-orders/{publicId}', [
                    SupplierProcurementController::class, 'show',
                ])->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
                    ->name('purchase-orders.show');

                Route::get('/purchase-orders/{publicId}/response', [
                    SupplierProcurementController::class,
                    'responseState',
                ])->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
                    ->name('purchase-orders.response.show');

                Route::get('/purchase-orders/{publicId}/quality-claims', [
                    SupplierProcurementController::class, 'qualityClaims',
                ])->whereUlid('publicId')
                    ->name('purchase-orders.quality-claims.index');

                Route::get('/catalog', [
                    SupplierProcurementController::class, 'catalog',
                ])->name('catalog.index');

                Route::get('/products/{publicId}/movements', [
                    SupplierProductController::class, 'movements',
                ])->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
                    ->name('products.movements');

                Route::get('/products/{publicId}', [
                    SupplierProductController::class, 'show',
                ])->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
                    ->name('products.show');
            });

        Route::middleware('throttle:20,1,supplier-write')
            ->group(function () {
                Route::post('/purchase-orders/{publicId}/response', [
                    SupplierProcurementController::class,
                    'respond',
                ])->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
                    ->name('purchase-orders.response.store');

                Route::post('/purchase-orders/{publicId}/quality-claims/{claim}/response', [
                    SupplierProcurementController::class, 'respondToClaim',
                ])->whereUlid('publicId')->whereUlid('claim')
                    ->name('purchase-orders.quality-claims.respond');

                Route::post('/products', [
                    SupplierProductController::class, 'store',
                ])->block(60, 10)->name('products.store');

                Route::patch('/products/{publicId}', [
                    SupplierProductController::class, 'update',
                ])->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
                    ->block(60, 10)->name('products.update');

                Route::post('/products/{publicId}/archive', [
                    SupplierProductController::class, 'archive',
                ])->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
                    ->block(60, 10)->name('products.archive');
            });
    });