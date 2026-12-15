<?php

use App\Modules\CRM\Http\Controllers\CustomerCareController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/customer-care')->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:30,1',
])->group(function (): void {
    Route::get('/{resource}', [CustomerCareController::class, 'index'])
        ->where('resource', 'inspections|corrective-actions|warranties|claims|interactions|tickets|feedback')->name('customer-care.index');

    Route::post('/{resource}', [CustomerCareController::class, 'store'])
        ->where('resource', 'inspections|corrective-actions|warranties|interactions')->name('customer-care.store');

    Route::post('/{resource}/{record}/transition', [CustomerCareController::class, 'transition'])
        ->where('resource', 'inspections|corrective-actions|claims|interactions|tickets|feedback')
        ->whereUlid('record')->name('customer-care.transition');

    Route::get('/tickets/{record}', [CustomerCareController::class, 'adminTicket'])
        ->whereUlid('record')->name('customer-care.adminTicket');

    Route::post('/tickets/{record}/messages', [CustomerCareController::class, 'adminReply'])
        ->whereUlid('record')->name('customer-care.adminReply');
});

Route::prefix('my-customer-care')->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'throttle:30,1',
])->group(function (): void {
    Route::get('/{resource}', [CustomerCareController::class, 'mine'])
        ->where('resource', 'tickets|warranties|claims|feedback')->name('customer-care.mine');

    Route::post('/{resource}', [CustomerCareController::class, 'submit'])
        ->where('resource', 'tickets|claims|feedback')->name('customer-care.submit');

    Route::get('/tickets/{record}', [CustomerCareController::class, 'myTicket'])
        ->whereUlid('record')->name('customer-care.myTicket');

    Route::post('/tickets/{record}/messages', [CustomerCareController::class, 'myReply'])
        ->whereUlid('record')->name('customer-care.myReply');
});