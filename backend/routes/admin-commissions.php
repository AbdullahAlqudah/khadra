<?php

use App\Modules\Finance\Http\Controllers\PartnerCommissionController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/commissions')
    ->name('admin.commissions.')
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
        Route::get('/', [PartnerCommissionController::class, 'index'])
            ->name('index');

        Route::post('/{partner}', [PartnerCommissionController::class, 'update'])
            ->whereUlid('partner')
            ->middleware('throttle:5,1')
            ->name('update');

        Route::get('/{partner}/history', [PartnerCommissionController::class, 'history'])
            ->whereUlid('partner')
            ->name('history');
    });