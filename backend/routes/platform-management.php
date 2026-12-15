<?php

use App\Modules\Content\Http\Controllers\PlatformController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/platform')->middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
    'role:super_admin',
    'throttle:30,1',
])->group(function (): void {
    $resources = 'initiatives|partnerships|metrics|records|targets|categories|entries|faqs|announcements|campaigns';

    Route::get('/options', [PlatformController::class, 'options'])->name('platform.options');

    Route::get('/sustainability-report', [PlatformController::class, 'report'])->name('platform.report');

    Route::get('/{resource}', [PlatformController::class, 'index'])
        ->where('resource', $resources)->name('platform.index');

    Route::post('/{resource}', [PlatformController::class, 'store'])
        ->where('resource', $resources)->name('platform.store');

    Route::put('/{resource}/{record}', [PlatformController::class, 'update'])
        ->where('resource', $resources)
        ->whereUlid('record')->name('platform.update');

    Route::post('/{resource}/{record}/transition', [PlatformController::class, 'transition'])
        ->where('resource', $resources)
        ->whereUlid('record')->name('platform.transition');
});

Route::prefix('content')->middleware('throttle:60,1')
    ->group(function (): void {
        Route::get('/{resource}', [PlatformController::class, 'publicIndex'])
            ->where('resource', 'entries|faqs|announcements|campaigns')->name('platform.publicIndex');

        Route::get('/entries/{slug}', [PlatformController::class, 'article'])
            ->where('slug', '[A-Za-z0-9_-]+')->name('platform.article');
    });