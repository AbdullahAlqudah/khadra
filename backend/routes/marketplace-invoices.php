<?php

use App\Modules\Finance\Http\Controllers\MarketplaceInvoiceController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/invoices')
    ->name('admin.invoices.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'throttle:30,1',
    ])->group(function (): void {
        Route::get('/', [MarketplaceInvoiceController::class, 'index'])
            ->name('index');

        Route::get('/eligible-orders',
            [MarketplaceInvoiceController::class, 'eligibleOrders'])
            ->name('eligible-orders');

        Route::get('/eligible-returns',
            [MarketplaceInvoiceController::class, 'eligibleReturns'])
            ->name('eligible-returns');

        Route::get('/{invoice}',
            [MarketplaceInvoiceController::class, 'show'])
            ->whereUlid('invoice')->name('show');

        Route::post('/orders/{order}',
            [MarketplaceInvoiceController::class, 'issue'])
            ->whereUlid('order')
            ->middleware('throttle:10,1')->name('issue');

        Route::post('/returns/{return}',
            [MarketplaceInvoiceController::class, 'credit'])
            ->whereUlid('return')
            ->middleware('throttle:10,1')->name('credit');
    });

Route::prefix('my-invoices')
    ->name('customer.invoices.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'throttle:30,1',
    ])->group(function (): void {
        Route::get('/',
            [MarketplaceInvoiceController::class, 'customerIndex'])
            ->name('index');

        Route::get('/{invoice}',
            [MarketplaceInvoiceController::class, 'customerShow'])
            ->whereUlid('invoice')->name('show');
    });