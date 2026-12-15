<?php

use App\Modules\Commerce\Http\Controllers\CatalogController;
use App\Modules\Commerce\Http\Controllers\AdminCatalogController;
use Illuminate\Support\Facades\Route;

Route::prefix('catalog')->name('catalog.')->middleware('throttle:60,1')->group(function (): void {
    Route::get('/categories', [CatalogController::class, 'categories'])->name('categories');
    Route::get('/products', [CatalogController::class, 'index'])->name('products.index');
    Route::get('/products/{slug}', [CatalogController::class, 'show'])
        ->where('slug', '[a-z0-9-]{1,120}')->name('products.show');
});

Route::prefix('admin/catalog')->name('admin.catalog.')->middleware([
    'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security',
    'account.active', 'admin.2fa', 'role:admin|super_admin', 'throttle:10,1,catalog-write:',
])->group(function (): void {
    Route::post('/categories', [AdminCatalogController::class, 'storeCategory'])
        ->middleware('permission:categories.create')->name('categories.store');
    Route::post('/products', [AdminCatalogController::class, 'storeProduct'])
        ->middleware('permission:products.create')->name('products.store');
    Route::post('/products/{product}/publish', [AdminCatalogController::class, 'publish'])
        ->whereUlid('product')->middleware('permission:products.approve')->name('products.publish');
});

Route::prefix('admin/catalog/specifications')
    ->name('admin.catalog.specifications.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'throttle:60,1',
    ])->group(function (): void {

        Route::get('/products', [
            \App\Modules\Commerce\Http\Controllers\ProductSpecificationController::class,
            'products',
        ])->name('products');

        Route::get('/categories/{category}', [
            \App\Modules\Commerce\Http\Controllers\ProductSpecificationController::class,
            'definitions',
        ])->whereUlid('category')->name('definitions');

        Route::get('/species', [
            \App\Modules\Commerce\Http\Controllers\ProductSpecificationController::class,
            'species',
        ])->name('species');

        Route::get('/species/{species}', [
            \App\Modules\Commerce\Http\Controllers\ProductSpecificationController::class,
            'speciesDetails',
        ])->whereUlid('species')->name('species.show');

        Route::get('/products/{product}', [
            \App\Modules\Commerce\Http\Controllers\ProductSpecificationController::class,
            'show',
        ])->whereUlid('product')->name('products.show');

        Route::put('/products/{product}/plant', [
            \App\Modules\Commerce\Http\Controllers\ProductSpecificationController::class,
            'savePlant',
        ])->whereUlid('product')
          ->middleware('throttle:10,1')
          ->name('plant.update');

        Route::put('/products/{product}/values', [
            \App\Modules\Commerce\Http\Controllers\ProductSpecificationController::class,
            'saveValues',
        ])->whereUlid('product')
          ->middleware('throttle:10,1')
          ->name('values.update');
    });

Route::prefix('admin/catalog/management')
    ->name('admin.catalog.management.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'throttle:60,1',
    ])->group(function (): void {

        $controller = \App\Modules\Commerce\Http\Controllers\CatalogManagementController::class;

        Route::get('/categories', [$controller, 'categories'])
            ->name('categories');

        Route::get('/units', [$controller, 'units'])
            ->name('units');

        Route::get('/products/{product}', [$controller, 'product'])
            ->whereUlid('product')
            ->name('products.show');

        Route::put('/products/{product}', [$controller, 'updateProduct'])
            ->whereUlid('product')
            ->middleware('throttle:10,1')
            ->name('products.update');

        Route::post('/products/{product}/variants', [$controller, 'addVariant'])
            ->whereUlid('product')
            ->middleware('throttle:10,1')
            ->name('variants.store');

        Route::put('/products/{product}/variants/{variant}', [$controller, 'updateVariant'])
            ->whereUlid('product')
            ->whereUlid('variant')
            ->middleware('throttle:10,1')
            ->name('variants.update');

        Route::get('/attributes', [$controller, 'attributes'])
            ->name('attributes.index');

        Route::post('/attributes', [$controller, 'createAttribute'])
            ->middleware('throttle:10,1')
            ->name('attributes.store');

        Route::post('/attributes/{attribute}/options', [$controller, 'addOption'])
            ->whereUlid('attribute')
            ->middleware('throttle:10,1')
            ->name('options.store');

        Route::put('/categories/{category}/attributes', [$controller, 'assignAttribute'])
            ->whereUlid('category')
            ->middleware('throttle:10,1')
            ->name('category-attributes.update');

        Route::post('/products/{product}/plant/verify', [$controller, 'verifyPlant'])
            ->whereUlid('product')
            ->middleware('throttle:10,1')
            ->name('plant.verify');
    });
