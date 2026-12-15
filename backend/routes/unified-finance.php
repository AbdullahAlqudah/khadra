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