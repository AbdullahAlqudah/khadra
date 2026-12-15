<?php

use App\Shared\Http\Controllers\Approvals\ApprovalController;
use Illuminate\Support\Facades\Route;

Route::prefix('approvals')
    ->name('approvals.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
    ])
    ->group(function (): void {

        Route::get('/my-requests', [
            ApprovalController::class,
            'myRequests',
        ])
            ->middleware('throttle:60,1')
            ->name('my-requests');

        Route::get('/review-queue', [
            ApprovalController::class,
            'reviewQueue',
        ])
            ->middleware([
                'permission:approvals.view',
                'permission:approvals.approve',
                'throttle:60,1',
            ])
            ->name('review-queue');

        Route::get('/{publicId}', [
            ApprovalController::class,
            'show',
        ])
            ->whereUlid('publicId')
            ->middleware('throttle:60,1')
            ->name('show');

        Route::post('/{publicId}/decision', [
            ApprovalController::class,
            'decide',
        ])
            ->whereUlid('publicId')
            ->middleware([
                'permission:approvals.view',
                'permission:approvals.approve',
                'throttle:20,1',
            ])
            ->block(60, 10)
            ->name('decision');
    });