<?php

use App\Modules\Agriculture\Http\Controllers\AgriculturalProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/agricultural-profiles')
    ->name('admin.agricultural-profiles.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'throttle:60,1,khadra-mega73-agriculture-total:',
    ])
    ->group(function (): void {
        $profiles = 'growing-profiles|seasons|irrigation|nutrition|treatments';
        $publishable = 'species|conditions|'.$profiles;

        Route::get('/{resource}', [
            AgriculturalProfileController::class, 'index',
        ])->where('resource', $profiles)
          ->middleware('permission:agriculture.view')
          ->name('index');

        Route::get('/{resource}/{record}', [
            AgriculturalProfileController::class, 'show',
        ])->where('resource', $profiles)
          ->whereUlid('record')
          ->middleware('permission:agriculture.view')
          ->name('show');

        Route::post('/{resource}', [
            AgriculturalProfileController::class, 'store',
        ])->where('resource', $profiles)
          ->middleware([
              'permission:agriculture.create',
              'throttle:10,1,khadra-mega73-agriculture-write:',
          ])->name('store');

        Route::put('/{resource}/{record}', [
            AgriculturalProfileController::class, 'update',
        ])->where('resource', $profiles)
          ->whereUlid('record')
          ->middleware([
              'permission:agriculture.update',
              'throttle:10,1,khadra-mega73-agriculture-write:',
          ])->name('update');

        Route::post('/sources/{record}/verify', [
            AgriculturalProfileController::class, 'verifySource',
        ])->whereUlid('record')
          ->middleware([
              'permission:agriculture.approve',
              'throttle:10,1,khadra-mega73-agriculture-write:',
          ])->name('sources.verify');

        Route::post('/conditions/{record}/species', [
            AgriculturalProfileController::class, 'linkCondition',
        ])->whereUlid('record')
          ->middleware([
              'permission:agriculture.update',
              'throttle:10,1,khadra-mega73-agriculture-write:',
          ])->name('conditions.species');

        Route::post('/{resource}/{record}/citations', [
            AgriculturalProfileController::class, 'cite',
        ])->where('resource', $publishable)
          ->whereUlid('record')
          ->middleware([
              'permission:agriculture.update',
              'throttle:10,1,khadra-mega73-agriculture-write:',
          ])->name('citations.store');

        Route::post('/{resource}/{record}/publish', [
            AgriculturalProfileController::class, 'publish',
        ])->where('resource', $publishable)
          ->whereUlid('record')
          ->middleware([
              'permission:agriculture.approve',
              'throttle:10,1,khadra-mega73-agriculture-write:',
          ])->name('publish');

        Route::post('/{resource}/{record}/unpublish', [
            AgriculturalProfileController::class, 'unpublish',
        ])->where('resource', $publishable)
          ->whereUlid('record')
          ->middleware([
              'permission:agriculture.approve',
              'throttle:10,1,khadra-mega73-agriculture-write:',
          ])->name('unpublish');
    });
