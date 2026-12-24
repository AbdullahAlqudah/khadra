<?php

use App\Modules\Services\Http\Controllers\AgriculturalServicesController as Services;
use App\Modules\Nursery\Http\Controllers\NurseryController;
use Illuminate\Support\Facades\Route;

Route::get('agricultural-services', [Services::class, 'catalog'])
    ->middleware('throttle:60,1,khadra-mega68-agricultural-services-1:')
    ->name('agricultural-services.catalog');

Route::prefix('customer/agricultural-services')
    ->name('customer.agricultural-services.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'throttle:30,1,khadra-mega68-agricultural-services-2:',
    ])->group(function (): void {
        Route::post('/requests/{record}/execution/reports/{report}/decision', [
            \App\Modules\Services\Http\Controllers\ServiceExecutionController::class,
            'decide',
        ])->whereUlid('record')->whereUlid('report')
            ->middleware('throttle:10,1,khadra-mega68-agricultural-services-3:')
            ->name('execution.decide');

        Route::get('/requests', [Services::class, 'myRequests'])
            ->name('requests.index');

        Route::post('/{service}/requests', [Services::class, 'requestService'])
            ->whereUlid('service')
            ->middleware('throttle:5,1,khadra-mega68-agricultural-services-4:')
            ->name('requests.store');

        Route::get('/requests/{record}', [Services::class, 'myDetails'])
            ->whereUlid('record')->name('requests.show');

        Route::post('/requests/{record}/quotes/{quote}/accept', [
            Services::class, 'accept',
        ])->whereUlid('record')->whereUlid('quote')
          ->name('quotes.accept');

        Route::post('/requests/{record}/cancel', [Services::class, 'cancel'])
            ->whereUlid('record')->name('requests.cancel');
    });

Route::prefix('admin')
    ->name('admin.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'throttle:60,1,khadra-mega68-agricultural-services-5:',
    ])->group(function (): void {

        Route::prefix('agricultural-services')
            ->name('agricultural-services.')
            ->group(function (): void {
                Route::post('/requests/{record}/execution', [
                    \App\Modules\Services\Http\Controllers\ServiceExecutionController::class,
                    'create',
                ])->whereUlid('record')->middleware([
                    'permission:services.update',
                    'permission:projects.create',
                    'throttle:10,1,khadra-mega68-agricultural-services-6:',
                ])->name('execution.create');

                Route::post('/requests/{record}/execution/reports', [
                    \App\Modules\Services\Http\Controllers\ServiceExecutionController::class,
                    'report',
                ])->whereUlid('record')->middleware([
                    'permission:services.update',
                    'permission:projects.view',
                    'throttle:10,1,khadra-mega68-agricultural-services-7:',
                ])->name('execution.report');

                Route::get('/catalog', [Services::class, 'adminCatalog'])
                    ->name('catalog');

                Route::post('/catalog', [Services::class, 'store'])
                    ->name('catalog.store');

                Route::put('/catalog/{service}', [Services::class, 'update'])
                    ->whereUlid('service')->name('catalog.update');

                Route::get('/requests', [Services::class, 'allRequests'])
                    ->name('requests.index');

                Route::get('/requests/{record}', [Services::class, 'adminDetails'])
                    ->whereUlid('record')->name('requests.show');

                Route::post('/requests/{record}/quotes', [Services::class, 'quote'])
                    ->whereUlid('record')->name('quotes.store');

                Route::post('/requests/{record}/transition', [
                    Services::class, 'transition',
                ])->whereUlid('record')->name('requests.transition');
            });

        Route::prefix('nursery')
            ->name('nursery.')
            ->group(function (): void {
                Route::get('/batches', [NurseryController::class, 'index'])
                    ->name('batches.index');

                Route::post('/batches', [NurseryController::class, 'store'])
                    ->name('batches.store');

                Route::get('/batches/{batch}', [NurseryController::class, 'show'])
                    ->whereUlid('batch')->name('batches.show');

                Route::post('/batches/{batch}/events', [NurseryController::class, 'event'])
                    ->whereUlid('batch')->name('events.store');
            });
    });

// KHADRA APPOINTMENT ROUTES

Route::prefix('customer/agricultural-services')
    ->name('customer.agricultural-services.appointments.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'throttle:30,1,khadra-mega68-agricultural-services-8:',
    ])->group(function (): void {

        Route::get('/requests/{record}/appointments', [
            \App\Modules\Services\Http\Controllers\AgriculturalAppointmentController::class,
            'customerIndex',
        ])->whereUlid('record')->name('index');

        Route::post('/appointments/{appointment}/respond', [
            \App\Modules\Services\Http\Controllers\AgriculturalAppointmentController::class,
            'respond',
        ])->whereUlid('appointment')->name('respond');

        Route::post('/appointments/{appointment}/cancel', [
            \App\Modules\Services\Http\Controllers\AgriculturalAppointmentController::class,
            'cancel',
        ])->whereUlid('appointment')->name('cancel');
    });

Route::prefix('account/agricultural-appointments')
    ->name('account.agricultural-appointments.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'throttle:30,1,khadra-mega68-agricultural-services-9:',
    ])->group(function (): void {

        Route::get('/', [
            \App\Modules\Services\Http\Controllers\AgriculturalAppointmentController::class,
            'expertIndex',
        ])->name('index');

        Route::post('/{appointment}/respond', [
            \App\Modules\Services\Http\Controllers\AgriculturalAppointmentController::class,
            'respond',
        ])->whereUlid('appointment')->name('respond');

        Route::post('/{appointment}/cancel', [
            \App\Modules\Services\Http\Controllers\AgriculturalAppointmentController::class,
            'cancel',
        ])->whereUlid('appointment')->name('cancel');
    });

Route::prefix('admin/agricultural-services')
    ->name('admin.agricultural-services.appointments.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'throttle:30,1,khadra-mega68-agricultural-services-10:',
    ])->group(function (): void {

        Route::get('/requests/{record}/appointments', [
            \App\Modules\Services\Http\Controllers\AgriculturalAppointmentController::class,
            'adminIndex',
        ])->whereUlid('record')->name('index');

        Route::post('/requests/{record}/appointments', [
            \App\Modules\Services\Http\Controllers\AgriculturalAppointmentController::class,
            'propose',
        ])->whereUlid('record')
          ->middleware('throttle:10,1,khadra-mega68-agricultural-services-11:')
          ->name('store');

        Route::post('/appointments/{appointment}/cancel', [
            \App\Modules\Services\Http\Controllers\AgriculturalAppointmentController::class,
            'adminCancel',
        ])->whereUlid('appointment')->name('cancel');
    });

Route::prefix('account/agricultural-appointment-notifications')
    ->name('account.agricultural-appointment-notifications.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'throttle:30,1,khadra-mega68-agricultural-services-12:',
    ])
    ->group(function (): void {
        Route::get('/', [
            \App\Modules\Services\Http\Controllers\AppointmentNotificationController::class,
            'index',
        ])->name('index');

        Route::post('/read-all', [
            \App\Modules\Services\Http\Controllers\AppointmentNotificationController::class,
            'readAll',
        ])->name('read-all');

        Route::post('/{notification}/read', [
            \App\Modules\Services\Http\Controllers\AppointmentNotificationController::class,
            'read',
        ])->whereNumber('notification')->name('read');
    });


Route::prefix('admin/agricultural-appointment-audit')
    ->name('admin.agricultural-appointment-audit.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'throttle:30,1,khadra-mega68-agricultural-services-13:',
    ])
    ->group(function (): void {
        Route::get('/{appointment}', [
            \App\Modules\Services\Http\Controllers\AppointmentAuditController::class,
            'index',
        ])->whereUlid('appointment')->name('index');
    });


Route::prefix('admin/agricultural-appointment-experts')
    ->name('admin.agricultural-appointment-experts.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'throttle:60,1,khadra-mega68-agricultural-services-14:',
    ])
    ->group(function (): void {
        Route::get('/{record}', [
            \App\Modules\Services\Http\Controllers\AppointmentExpertController::class,
            'index',
        ])->whereUlid('record')->name('index');
    });
