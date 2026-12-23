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
\Illuminate\Support\Facades\Route::prefix('my-customer-care')->middleware([
    'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security', 'account.active',
    'throttle:30,1,khadra-support-inbox:',
])->group(function () {
    \Illuminate\Support\Facades\Route::get('/notifications', [\App\Modules\CRM\Http\Controllers\SupportWorkflowController::class, 'customerInbox'])->name('customer-care.notifications.index');
    \Illuminate\Support\Facades\Route::post('/notifications/read-all', [\App\Modules\CRM\Http\Controllers\SupportWorkflowController::class, 'customerReadAll'])->name('customer-care.notifications.read-all');
    \Illuminate\Support\Facades\Route::post('/notifications/{notification}/read', [\App\Modules\CRM\Http\Controllers\SupportWorkflowController::class, 'customerRead'])->whereUuid('notification')->name('customer-care.notifications.read');
});

\Illuminate\Support\Facades\Route::prefix('admin/customer-care')->middleware([
    'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security',
    'account.active', 'admin.2fa', 'role:super_admin', 'throttle:30,1,khadra-support-staff:',
])->group(function () {
    \Illuminate\Support\Facades\Route::get('/notifications', [\App\Modules\CRM\Http\Controllers\SupportWorkflowController::class, 'staffInbox'])->name('customer-care.staff-notifications.index');
    \Illuminate\Support\Facades\Route::post('/notifications/read-all', [\App\Modules\CRM\Http\Controllers\SupportWorkflowController::class, 'staffReadAll'])->name('customer-care.staff-notifications.read-all');
    \Illuminate\Support\Facades\Route::post('/notifications/{notification}/read', [\App\Modules\CRM\Http\Controllers\SupportWorkflowController::class, 'staffRead'])->whereUuid('notification')->name('customer-care.staff-notifications.read');
    \Illuminate\Support\Facades\Route::get('/tickets/queue-summary', [\App\Modules\CRM\Http\Controllers\SupportWorkflowController::class, 'summary'])->name('customer-care.tickets.queue-summary');
    \Illuminate\Support\Facades\Route::post('/tickets/{record}/triage', [\App\Modules\CRM\Http\Controllers\SupportWorkflowController::class, 'triage'])->whereUlid('record')->name('customer-care.tickets.triage');
});
\Illuminate\Support\Facades\Route::middleware([
    'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security', 'account.active',
    'admin.2fa', 'role:super_admin', 'throttle:30,1,khadra-warranty-admin:',
])->prefix('admin/customer-care')->group(function () {
    \Illuminate\Support\Facades\Route::get(
        'warranties/order-lines',
        [\App\Modules\Quality\Http\Controllers\WarrantyWorkflowController::class, 'options']
    )->name('customer-care.warranties.order-lines');
    \Illuminate\Support\Facades\Route::get(
        'claims/{claim}/history',
        [\App\Modules\Quality\Http\Controllers\WarrantyWorkflowController::class, 'adminHistory']
    )->whereUlid('claim')->name('customer-care.claims.admin-history');
});
\Illuminate\Support\Facades\Route::get(
    'my-customer-care/claims/{claim}/history',
    [\App\Modules\Quality\Http\Controllers\WarrantyWorkflowController::class, 'myHistory']
)->whereUlid('claim')->middleware([
    'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security', 'account.active',
    'throttle:30,1,khadra-warranty-history:',
])->name('customer-care.claims.my-history');
