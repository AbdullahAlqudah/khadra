<?php

use App\Modules\Commerce\Http\Controllers\CatalogImageController;
use App\Modules\Agriculture\Http\Controllers\CuratedPlantImageController;
use Illuminate\Support\Facades\Route;

Route::get('/catalog/media/{image}/{size}', [CatalogImageController::class, 'show'])
    ->whereUlid('image')->whereIn('size', ['thumb', 'display'])
    ->middleware('throttle:240,1')->name('catalog.media.show');

Route::prefix('admin/catalog-media')->name('admin.catalog-media.')->middleware([
    'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security',
    'account.active', 'admin.2fa', 'role:super_admin', 'throttle:120,1',
])->group(function (): void {
    Route::get('/curated-plants', [CuratedPlantImageController::class, 'index'])
        ->middleware('permission:agriculture.view')->name('curated-plants.index');
    Route::post('/curated-plants/{key}', [CuratedPlantImageController::class, 'store'])
        ->where('key', '[a-z0-9-]+')
        ->middleware(['permission:agriculture.view', 'permission:agriculture.update', 'throttle:24,1,curated-plant-import'])
        ->name('curated-plants.import');

    Route::get('/{kind}/{owner}/{image}/preview', [CatalogImageController::class, 'preview'])
        ->whereIn('kind', ['product', 'plant'])->whereUlid('owner')->whereUlid('image')->name('preview');
    Route::get('/{kind}/{owner}', [CatalogImageController::class, 'index'])
        ->whereIn('kind', ['product', 'plant'])->whereUlid('owner')->name('index');
    Route::post('/{kind}/{owner}', [CatalogImageController::class, 'store'])
        ->whereIn('kind', ['product', 'plant'])->whereUlid('owner')
        ->middleware('throttle:10,1')->name('store');
    Route::patch('/{kind}/{owner}/{image}', [CatalogImageController::class, 'change'])
        ->whereIn('kind', ['product', 'plant'])->whereUlid('owner')->whereUlid('image')
        ->middleware('throttle:20,1')->name('change');
});
