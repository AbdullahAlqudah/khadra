<?php

use App\Modules\Finance\Http\Controllers\FinanceController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/finance')
    ->name('admin.finance.')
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
        Route::get('/overview', [FinanceController::class, 'overview'])
            ->name('overview');

        Route::get('/trial-balance', [FinanceController::class, 'trialBalance'])
            ->name('trial-balance');

        Route::get('/payments', [FinanceController::class, 'payments'])
            ->name('payments');

        Route::get('/refunds', [FinanceController::class, 'refunds'])
            ->name('refunds');

        Route::get('/sellers', [FinanceController::class, 'sellers'])
            ->name('sellers');

        Route::get('/reconciliation', [FinanceController::class, 'reconciliation'])
            ->middleware('throttle:5,1,khadra-finance-reconciliation:')
            ->name('reconciliation');
    });

Route::get(
    'admin/finance/commerce-monitor',
    \App\Modules\Commerce\Http\Controllers\CommerceFinancialMonitorController::class
)->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:5,1,khadra-admin.finance.commerce-monitor:',
])->name('admin.finance.commerce-monitor');
