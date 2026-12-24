<?php

use App\Modules\Agriculture\Http\Controllers\AgriculturalKnowledgeController;
use Illuminate\Support\Facades\Route;

Route::prefix('agriculture')
    ->name('agriculture.')
    ->middleware('throttle:60,1')
    ->group(function (): void {
        Route::get('/species', [
            AgriculturalKnowledgeController::class,
            'publicSpecies',
        ])->name('species.index');

        Route::get('/species/{slug}', [
            AgriculturalKnowledgeController::class,
            'publicSpeciesDetails',
        ])->where('slug', '[a-z0-9-]+')
          ->name('species.show');
    });

Route::prefix('admin/agriculture')
    ->name('admin.agriculture.')
    ->where([
        'resource' => 'families|species|varieties|soils|climates|conditions|sources',
        'record' => '[0-9A-HJKMNP-TV-Z]{26}',
    ])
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

        Route::get('/knowledge-pack', [
            AgriculturalKnowledgeController::class, 'knowledgePack',
        ])->middleware('permission:agriculture.view')->name('knowledge-pack');

        Route::get('/expansion-pack', [
            AgriculturalKnowledgeController::class, 'expansionPack',
        ])->middleware('permission:agriculture.view')->name('expansion-pack');

        Route::get('/{resource}', [
            AgriculturalKnowledgeController::class, 'index',
        ])->middleware('permission:agriculture.view')
          ->name('index');

        Route::get('/{resource}/{record}', [
            AgriculturalKnowledgeController::class, 'show',
        ])->middleware('permission:agriculture.view')
          ->name('show');

        Route::post('/{resource}', [
            AgriculturalKnowledgeController::class, 'store',
        ])->middleware([
            'permission:agriculture.create',
            'throttle:10,1,khadra-mega73-agriculture-write:',
        ])->name('store');

        Route::put('/{resource}/{record}', [
            AgriculturalKnowledgeController::class, 'update',
        ])->middleware([
            'permission:agriculture.update',
            'throttle:10,1,khadra-mega73-agriculture-write:',
        ])->name('update');

        Route::patch('/{resource}/{record}/status', [
            AgriculturalKnowledgeController::class, 'status',
        ])->middleware([
            'permission:agriculture.update',
            'throttle:10,1,khadra-mega73-agriculture-write:',
        ])->name('status');
    });
