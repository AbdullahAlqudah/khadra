<?php

use App\Modules\Finance\Http\Controllers\UnifiedFinancialController;
use Illuminate\Support\Facades\Route;

Route::get('admin/unified-finance', UnifiedFinancialController::class)
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'throttle:30,1',
    ])->name('unified-finance.index');

Route::prefix('admin/finance/control')
    ->name('admin.finance.control.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'permission:finance.view',
        'throttle:30,1,khadra-financial-control:',
    ])
    ->group(function (): void {
        Route::get('/marketplace', [
            \App\Modules\Finance\Http\Controllers\FinancialControlController::class,
            'marketplace',
        ])->name('marketplace');

        Route::get('/procurement', [
            \App\Modules\Finance\Http\Controllers\FinancialControlController::class,
            'procurement',
        ])->middleware([
            'permission:procurement.view',
            'permission:procurement.approve',
            'permission:organizations.view',
        ])->name('procurement');
    });