<?php

use App\Modules\Commerce\Http\Controllers\MarketplaceController;
use Illuminate\Support\Facades\Route;

Route::get('catalog/products/{slug}/offers', [MarketplaceController::class, 'offers'])
    ->where('slug', '[a-z0-9-]{1,120}')->middleware('throttle:60,1')->name('catalog.products.offers');

Route::post('marketplace/webhooks/sandbox', [MarketplaceController::class, 'paymentEvent'])
    ->middleware('throttle:60,1,marketplace-webhook:')->name('marketplace.webhooks.sandbox');

Route::prefix('admin/marketplace/settlements')->name('admin.marketplace.settlements.')->middleware([
    'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security', 'account.active',
    'admin.2fa', 'role:admin|super_admin', 'permission:finance.view',
])->group(function (): void {
    Route::get('/', [MarketplaceController::class, 'settlementQueue'])
        ->middleware('throttle:60,1,marketplace-settlement-read:')->name('index');
    Route::post('/{shipment}', [MarketplaceController::class, 'recordSettlement'])
        ->whereUlid('shipment')->middleware(['permission:finance.approve', 'throttle:15,1,marketplace-settlement:'])->name('record');
});

Route::get('admin/marketplace/journal', [MarketplaceController::class, 'journal'])->middleware([
    'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security', 'account.active', 'admin.2fa',
    'role:admin|super_admin', 'permission:finance.view', 'throttle:60,1,marketplace-journal:',
])->name('admin.marketplace.journal');

Route::prefix('marketplace')->name('marketplace.')->middleware([
    'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security', 'account.active', 'throttle:60,1',
])->whereUlid(['customer', 'activity', 'listing', 'order'])->group(function (): void {
    Route::get('/sellers/{activity}/inventory', [MarketplaceController::class, 'sellerInventory'])->name('seller.inventory');
    Route::put('/sellers/{activity}/inventory/{balance}/listing', [MarketplaceController::class, 'saveListing'])
        ->whereNumber('balance')->middleware('throttle:15,1,marketplace-sell:')->name('seller.listing');
    Route::get('/sellers/{activity}/orders', [MarketplaceController::class, 'sellerOrders'])->name('seller.orders');
    Route::get('/sellers/{activity}/orders/{order}', [MarketplaceController::class, 'sellerOrder'])->name('seller.order');
    Route::post('/sellers/{activity}/orders/{order}/dispatch', [MarketplaceController::class, 'dispatch'])
        ->middleware('throttle:15,1,marketplace-dispatch:')->name('seller.dispatch');
    Route::get('/sellers/{activity}/returns', [MarketplaceController::class, 'sellerReturns'])->name('seller.returns');
    Route::get('/sellers/{activity}/settlements', [MarketplaceController::class, 'sellerSettlements'])->name('seller.settlements');
    Route::post('/sellers/{activity}/returns/{return}/decision', [MarketplaceController::class, 'decideReturn'])
        ->whereUlid('return')->middleware('throttle:15,1,marketplace-return-decision:')->name('seller.returns.decision');
    Route::get('/customers/{customer}/cart', [MarketplaceController::class, 'cart'])->name('cart.index');
    Route::put('/customers/{customer}/cart/{listing}', [MarketplaceController::class, 'quantity'])
        ->middleware('throttle:30,1,marketplace-cart:')->name('cart.quantity');
    Route::post('/customers/{customer}/checkout', [MarketplaceController::class, 'checkout'])
        ->middleware(['legal.consents', 'throttle:8,1,marketplace-checkout:'])->name('checkout');
    Route::get('/customers/{customer}/orders/{order}', [MarketplaceController::class, 'order'])->name('orders.show');
    Route::get('/customers/{customer}/orders', [MarketplaceController::class, 'orders'])->name('orders.index');
    Route::put('/customers/{customer}/orders/{order}/destination', [MarketplaceController::class, 'setDestination'])
        ->middleware('throttle:12,1,marketplace-destination:')->name('orders.destination');
    Route::post('/customers/{customer}/orders/{order}/shipments/{shipment}/receive', [MarketplaceController::class, 'receiveShipment'])
        ->whereUlid('shipment')->middleware('throttle:15,1,marketplace-receive:')->name('orders.receive');
    Route::post('/customers/{customer}/orders/{order}/lines/{line}/returns', [MarketplaceController::class, 'requestReturn'])
        ->whereNumber('line')->middleware('throttle:12,1,marketplace-return:')->name('orders.returns.request');
    Route::post('/customers/{customer}/orders/{order}/cancel', [MarketplaceController::class, 'cancel'])
        ->middleware('throttle:12,1,marketplace-cancel:')->name('orders.cancel');
    Route::post('/customers/{customer}/orders/{order}/payments', [MarketplaceController::class, 'startPayment'])
        ->middleware(['legal.consents', 'throttle:12,1,marketplace-payment:'])->name('payments.start');
    Route::post('/customers/{customer}/orders/{order}/payments/{attempt}/simulate', [MarketplaceController::class, 'simulatePayment'])
        ->whereUlid('attempt')->middleware(['legal.consents', 'throttle:12,1,marketplace-payment:'])->name('payments.simulate');
});


Route::get(
    'admin/inventory/integrity',
    \App\Modules\Inventory\Http\Controllers\InventoryIntegrityController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:5,1,khadra-admin.inventory.integrity:',
])->name('admin.inventory.integrity');

\Illuminate\Support\Facades\Route::get(
    'admin/workforce/integrity',
    \App\Modules\Workforce\Http\Controllers\Admin\WorkforceIntegrityController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:5,1,khadra-admin.workforce.integrity:',
])->name('admin.workforce.integrity');

\Illuminate\Support\Facades\Route::get(
    'admin/inventory/batch-allocations',
    \App\Modules\Inventory\Http\Controllers\BatchAllocationMonitorController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:5,1,khadra-admin.inventory.batch-allocations:',
])->name('admin.inventory.batch-allocations');

\Illuminate\Support\Facades\Route::get(
    'admin/erp/readiness',
    \App\Modules\Inventory\Http\Controllers\ErpReadinessController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:5,1,khadra-admin.erp.readiness:',
])->name('admin.erp.readiness');

\Illuminate\Support\Facades\Route::get(
    'admin/erp/operations',
    \App\Modules\Inventory\Http\Controllers\ErpOperationsController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:5,1,khadra-admin.erp.operations:',
])->name('admin.erp.operations');


\Illuminate\Support\Facades\Route::post(
    'marketplace/webhooks/stripe',
    \App\Modules\Commerce\Http\Controllers\StripeWebhookController::class
)->middleware('throttle:120,1')
    ->name('marketplace.webhooks.stripe');

\Illuminate\Support\Facades\Route::get(
    'admin/finance/external-payments',
    \App\Modules\Commerce\Http\Controllers\ExternalPaymentMonitorController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:10,1,khadra-admin.finance.external-payments:',
])->name('admin.finance.external-payments');


\Illuminate\Support\Facades\Route::middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'throttle:30,1',
])->prefix('marketplace/transfers')->group(function () {

    \Illuminate\Support\Facades\Route::get(
        '/',
        [
            \App\Modules\Commerce\Http\Controllers\CustomerTransferController::class,
            'index',
        ]
    )->name('marketplace.transfers.index');

    \Illuminate\Support\Facades\Route::get(
        '/{transfer}',
        [
            \App\Modules\Commerce\Http\Controllers\CustomerTransferController::class,
            'show',
        ]
    )->whereUlid('transfer')
        ->name('marketplace.transfers.show');

    \Illuminate\Support\Facades\Route::post(
        '/orders/{order}',
        [
            \App\Modules\Commerce\Http\Controllers\CustomerTransferController::class,
            'store',
        ]
    )->whereUlid('order')
        ->middleware('throttle:5,1')
        ->name('marketplace.transfers.store');
});

\Illuminate\Support\Facades\Route::middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:20,1,khadra-admin-finance-transfers:',
])->prefix('admin/finance/transfers')->group(function () {

    \Illuminate\Support\Facades\Route::get(
        '/',
        [
            \App\Modules\Commerce\Http\Controllers\AdminTransferController::class,
            'index',
        ]
    )->name('admin.finance.transfers.index');

    \Illuminate\Support\Facades\Route::get(
        '/overview',
        [
            \App\Modules\Commerce\Http\Controllers\AdminTransferController::class,
            'overview',
        ]
    )->name('admin.finance.transfers.overview');

    \Illuminate\Support\Facades\Route::post(
        '/{transfer}/review',
        [
            \App\Modules\Commerce\Http\Controllers\AdminTransferController::class,
            'review',
        ]
    )->whereUlid('transfer')
        ->middleware('throttle:5,1,khadra-transfer-review:')
        ->name('admin.finance.transfers.review');
});


\Illuminate\Support\Facades\Route::get(
    'admin/finance/payment-reconciliation/{transfer}',
    \App\Modules\Commerce\Http\Controllers\TransferReconciliationController::class
)->whereUlid('transfer')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'throttle:10,1,khadra-admin.finance.payment-reconciliation:',
    ])->name('admin.finance.payment-reconciliation');


\Illuminate\Support\Facades\Route::get(
    'marketplace/payment-methods',
    \App\Modules\Commerce\Http\Controllers\PaymentAvailabilityController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'throttle:30,1',
])->name('marketplace.payment-methods');


\Illuminate\Support\Facades\Route::get(
    'admin/finance/transfers/{transfer}/history',
    \App\Modules\Commerce\Http\Controllers\TransferReviewHistoryController::class
)->whereUlid('transfer')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'throttle:20,1,khadra-admin.finance.transfers.history:',
    ])->name('admin.finance.transfers.history');


\Illuminate\Support\Facades\Route::get(
    'admin/finance/transfer-integrity',
    \App\Modules\Commerce\Http\Controllers\TransferIntegrityController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:10,1,khadra-admin.finance.transfer-integrity:',
])->name('admin.finance.transfer-integrity');


\Illuminate\Support\Facades\Route::middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'throttle:30,1',
])->prefix('wallet')->group(function () {
    \Illuminate\Support\Facades\Route::get(
        '/',
        [
            \App\Modules\Finance\Http\Controllers\WalletController::class,
            'index',
        ]
    )->name('wallet.index');

    \Illuminate\Support\Facades\Route::get(
        '{wallet}/history',
        [
            \App\Modules\Finance\Http\Controllers\WalletController::class,
            'history',
        ]
    )->whereUlid('wallet')->name('wallet.history');
});

\Illuminate\Support\Facades\Route::get(
    'admin/finance/wallet-integrity',
    \App\Modules\Finance\Http\Controllers\WalletIntegrityController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:10,1,khadra-admin.finance.wallet-integrity:',
])->name('admin.finance.wallet-integrity');


\Illuminate\Support\Facades\Route::middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:20,1,khadra-admin-erp-action-center:',
])->prefix('admin/erp/action-center')->group(function () {
    \Illuminate\Support\Facades\Route::get(
        '/',
        [
            \App\Modules\Inventory\Http\Controllers\ErpActionCenterController::class,
            'index',
        ]
    )->name('admin.erp.action-center');

    \Illuminate\Support\Facades\Route::get(
        'stock',
        [
            \App\Modules\Inventory\Http\Controllers\ErpActionCenterController::class,
            'stock',
        ]
    )->name('admin.erp.action-center.stock');

    \Illuminate\Support\Facades\Route::get(
        'batches',
        [
            \App\Modules\Inventory\Http\Controllers\ErpActionCenterController::class,
            'batches',
        ]
    )->name('admin.erp.action-center.batches');
});
\Illuminate\Support\Facades\Route::get(
    'admin/operations/marketplace-delivery-monitor',
    \App\Modules\Commerce\Http\Controllers\MarketplaceDeliveryMonitorController::class
)->middleware([
    'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security',
    'account.active', 'admin.2fa', 'role:super_admin',
    'throttle:20,1,khadra-marketplace-delivery-monitor:',
])->name('admin.operations.marketplace-delivery-monitor');
