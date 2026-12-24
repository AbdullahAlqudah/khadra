<?php

use App\Modules\Partners\Http\Controllers\PartnerOperationsController as Partner;
use App\Modules\Workforce\Http\Controllers\EmployeeOperationsController as Employee;
use Illuminate\Support\Facades\Route;

Route::middleware(['stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security', 'account.active'])
    ->group(function (): void {
        Route::prefix('employee-operations')->name('employee-operations.')
            ->middleware('workspace.context:employee,operational')->group(function (): void {
                Route::get('/', [Employee::class, 'index'])->middleware('throttle:60,1,employee-operations-read')->name('index');
                Route::post('/work-logs', [Employee::class, 'submit'])->middleware('throttle:10,1,employee-operations-submit')->name('logs.submit');
            });
        Route::prefix('partner-operations')->name('partner-operations.')
            ->middleware('workspace.context:partner,operational')->group(function (): void {
                Route::get('/nursery', [Partner::class, 'nursery'])->middleware('throttle:60,1,partner-nursery-read')->name('nursery.index');
                Route::post('/nursery/batches', [Partner::class, 'createBatch'])->middleware('throttle:10,1,partner-nursery-create')->name('nursery.store');
                Route::post('/nursery/batches/{batch}/events', [Partner::class, 'batchEvent'])->whereUlid('batch')->middleware('throttle:20,1,partner-nursery-events')->name('nursery.events');
                Route::get('/services', [Partner::class, 'services'])->middleware('throttle:60,1,partner-services-read')->name('services.index');
                Route::post('/services/{record}/quote', [Partner::class, 'quote'])->whereUlid('record')->middleware('throttle:10,1,partner-service-quote')->name('services.quote');
            });
    });
