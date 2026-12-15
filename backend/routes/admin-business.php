<?php

use App\Modules\Organizations\Http\Controllers\AdminOrganizationController;
use App\Modules\Partners\Http\Controllers\AdminPartnerController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:admin|super_admin',
        'throttle:60,1',
    ])
    ->group(function (): void {

        Route::middleware('permission:organizations.view')
            ->group(function (): void {

                Route::get('/organizations', [
                    AdminOrganizationController::class,
                    'index',
                ])->name('organizations.index');

                Route::get('/organizations/{publicId}', [
                    AdminOrganizationController::class,
                    'show',
                ])
                    ->whereUlid('publicId')
                    ->name('organizations.show');
            });

        Route::middleware('permission:partners.view')
            ->group(function (): void {

                Route::get('/partners', [
                    AdminPartnerController::class,
                    'index',
                ])->name('partners.index');

                Route::get('/partners/{publicId}', [
                    AdminPartnerController::class,
                    'show',
                ])
                    ->whereUlid('publicId')
                    ->name('partners.show');
            });
    });