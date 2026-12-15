<?php

use App\Shared\Http\Controllers\Approvals\ApprovalConfigurationController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/approval-workflows')
    ->name('admin.approval-workflows.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'role:super_admin',
        'admin.2fa',
        'permission:approvals.view',
    ])
    ->group(function (): void {

        Route::get('/', [
            ApprovalConfigurationController::class,
            'index',
        ])
            ->middleware('throttle:60,1')
            ->name('index');

        Route::post('/', [
            ApprovalConfigurationController::class,
            'store',
        ])
            ->middleware([
                'permission:approvals.create',
                'throttle:10,1',
            ])
            ->block(60, 10)
            ->name('store');

        Route::get('/{code}', [
            ApprovalConfigurationController::class,
            'show',
        ])
            ->where('code', '[a-z][a-z0-9_]*')
            ->middleware('throttle:60,1')
            ->name('show');

        Route::post('/{code}/versions/{version}/publish', [
            ApprovalConfigurationController::class,
            'publish',
        ])
            ->where('code', '[a-z][a-z0-9_]*')
            ->whereNumber('version')
            ->middleware([
                'permission:approvals.approve',
                'throttle:10,1',
            ])
            ->block(60, 10)
            ->name('publish');

        Route::delete('/{code}/versions/{version}', [
            ApprovalConfigurationController::class,
            'discardDraft',
        ])
            ->where('code', '[a-z][a-z0-9_]*')
            ->whereNumber('version')
            ->middleware([
                'permission:approvals.delete',
                'throttle:10,1',
            ])
            ->block(60, 10)
            ->name('discard-draft');
    });