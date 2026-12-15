<?php

use App\Shared\Http\Controllers\Approvals\OrganizationApprovalController;
use Illuminate\Support\Facades\Route;

Route::prefix('organizations/{organizationPublicId}/approvals')
    ->name('organizations.approvals.')
    ->whereUlid('organizationPublicId')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'legal.consents',
    ])
    ->group(function (): void {

        Route::get('/review-queue', [
            OrganizationApprovalController::class,
            'reviewQueue',
        ])
            ->middleware('throttle:60,1')
            ->name('review-queue');

        Route::get('/{publicId}', [
            OrganizationApprovalController::class,
            'show',
        ])
            ->whereUlid('publicId')
            ->middleware('throttle:60,1')
            ->name('show');

        Route::post('/{publicId}/decision', [
            OrganizationApprovalController::class,
            'decide',
        ])
            ->whereUlid('publicId')
            ->middleware('throttle:20,1')
            ->block(60, 10)
            ->name('decision');
    });
