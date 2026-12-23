<?php

use App\Modules\Logistics\Http\Controllers\OperationsController;
use Illuminate\Support\Facades\Route;

Route::prefix('operations')->middleware('throttle:60,1')
    ->group(function (): void {
        Route::get('/plans', [OperationsController::class, 'plans'])->name('operations.plans');
        Route::get('/equipment', [OperationsController::class, 'catalog'])->name('operations.catalog');
    });

Route::prefix('my-operations')->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'throttle:30,1',
])->group(function (): void {
    Route::get('/subscriptions', [OperationsController::class, 'mySubscriptions'])->name('operations.mySubscriptions');
    Route::post('/subscriptions', [OperationsController::class, 'subscribe'])->name('operations.subscribe');
    Route::post('/subscriptions/{record}/cancel', [OperationsController::class, 'cancelSubscription'])
        ->whereUlid('record')->name('operations.cancelSubscription');
    Route::get('/rentals', [OperationsController::class, 'myRentals'])->name('operations.myRentals');
    Route::post('/rentals', [OperationsController::class, 'rent'])->name('operations.rent');
});

Route::prefix('admin/operations')->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:30,1',
])->group(function (): void {
    Route::get('/currencies', [OperationsController::class, 'currencies'])->name('operations.currencies');

    Route::get('/{resource}', [OperationsController::class, 'index'])
        ->where('resource', 'plans|subscriptions|equipment|maintenance|rentals|vehicles|drivers|deliveries')->name('operations.index');

    Route::post('/{resource}', [OperationsController::class, 'store'])
        ->where('resource', 'plans|equipment|maintenance|vehicles|drivers|deliveries')->name('operations.store');

    Route::post('/{resource}/{record}/transition', [OperationsController::class, 'transition'])
        ->where('resource', 'subscriptions|maintenance|rentals|deliveries')
        ->whereUlid('record')->name('operations.transition');

    Route::post('/plans/{record}/features', [OperationsController::class, 'feature'])
        ->whereUlid('record')->name('operations.feature');
});

\Illuminate\Support\Facades\Route::get(
    'my-operations/entitlements',
    \App\Modules\Subscriptions\Http\Controllers\SubscriptionEntitlementController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'throttle:30,1',
])->name('operations.entitlements');

\Illuminate\Support\Facades\Route::get(
    'admin/finance/monetization-integrity',
    \App\Modules\Finance\Http\Controllers\MonetizationIntegrityController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:5,1,khadra-admin.finance.monetization-integrity:',
])->name('admin.finance.monetization-integrity');

\Illuminate\Support\Facades\Route::middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
])->group(function () {
    \Illuminate\Support\Facades\Route::get(
        'my-operations/subscription-history',
        \App\Modules\Subscriptions\Http\Controllers\SubscriptionHistoryController::class
    )->middleware('throttle:30,1')
        ->name('operations.subscription-history');

    \Illuminate\Support\Facades\Route::post(
        'my-operations/subscriptions/{subscription}/renew',
        \App\Modules\Subscriptions\Http\Controllers\SubscriptionRenewalController::class
    )->where(
        'subscription',
        '[0-9A-HJKMNP-TV-Z]{26}'
    )->middleware('throttle:10,1')
        ->name('operations.subscription-renewal');
});

\Illuminate\Support\Facades\Route::get(
    'admin/finance/subscription-report',
    \App\Modules\Subscriptions\Http\Controllers\SubscriptionFinancialController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:5,1,khadra-admin.finance.subscription-report:',
])->name('admin.finance.subscription-report');


\Illuminate\Support\Facades\Route::get(
    'my-operations/subscriptions/{subscription}/payment-readiness',
    \App\Modules\Subscriptions\Http\Controllers\SubscriptionPaymentReadinessController::class
)->whereUlid('subscription')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'throttle:30,1',
    ])->name('operations.subscriptions.payment-readiness');

\Illuminate\Support\Facades\Route::get(
    'admin/finance/financial-readiness',
    \App\Modules\Finance\Http\Controllers\FinancialReadinessController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:10,1,khadra-admin.finance.financial-readiness:',
])->name('admin.finance.financial-readiness');


\Illuminate\Support\Facades\Route::middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'throttle:20,1',
])->group(function () {
    \Illuminate\Support\Facades\Route::get(
        'my-operations/equipment/{equipment}/availability',
        [
            \App\Modules\Equipment\Http\Controllers\EquipmentWorkflowController::class,
            'availability',
        ]
    )->whereUlid('equipment')
        ->name('operations.equipment.availability');

    \Illuminate\Support\Facades\Route::post(
        'my-operations/rentals/{rental}/cancel',
        [
            \App\Modules\Equipment\Http\Controllers\EquipmentWorkflowController::class,
            'cancel',
        ]
    )->whereUlid('rental')
        ->middleware('throttle:5,1')
        ->name('operations.rentals.cancel');
});

\Illuminate\Support\Facades\Route::middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:20,1',
])->group(function () {
    \Illuminate\Support\Facades\Route::get(
        'admin/erp/workflow-audit',
        \App\Modules\Logistics\Http\Controllers\OperationsWorkflowAuditController::class
    )->name('admin.erp.workflow-audit');

    \Illuminate\Support\Facades\Route::get(
        'admin/operations/deliveries/{delivery}/history',
        \App\Modules\Logistics\Http\Controllers\DeliveryHistoryController::class
    )->whereUlid('delivery')
        ->name('admin.operations.deliveries.history');
});


\Illuminate\Support\Facades\Route::get(
    'admin/erp/business-operations',
    \App\Modules\Inventory\Http\Controllers\BusinessOperationsReportController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:10,1,khadra-admin.erp.business-operations:',
])->name('admin.erp.business-operations');
\Illuminate\Support\Facades\Route::prefix('admin/operations/plans')->middleware([
    'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security',
    'account.active', 'admin.2fa', 'role:super_admin', 'throttle:20,1,khadra-plan-governance:',
])->group(function () {
    \Illuminate\Support\Facades\Route::post('/{plan}/revise', [
        \App\Modules\Subscriptions\Http\Controllers\SubscriptionPlanGovernanceController::class, 'revise',
    ])->whereUlid('plan')->middleware('throttle:5,1,khadra-plan-revise:')->name('operations.plans.revise');
    \Illuminate\Support\Facades\Route::get('/{plan}/revision-history', [
        \App\Modules\Subscriptions\Http\Controllers\SubscriptionPlanGovernanceController::class, 'history',
    ])->whereUlid('plan')->name('operations.plans.revision-history');
});

\Illuminate\Support\Facades\Route::get('my-operations/subscriptions/{subscription}/renewal-offer', [
    \App\Modules\Subscriptions\Http\Controllers\SubscriptionPlanGovernanceController::class, 'renewalOffer',
])->whereUlid('subscription')->middleware([
    'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security',
    'account.active', 'throttle:20,1,khadra-renew-offer:',
])->name('operations.subscriptions.renewal-offer');
