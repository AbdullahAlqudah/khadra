<?php

use App\Modules\Identity\Verification\Http\Controllers\ExpertApprovalController;
use App\Modules\Partners\Http\Controllers\PartnerActivationController;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
    'admin.2fa',
])->group(function (): void {

    Route::patch('/expert-profile/publication', [
        ExpertApprovalController::class,
        'publication',
    ])
        ->middleware('throttle:10,1')
        ->block(60, 10)
        ->name('expert-profile.publication');

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin|super_admin')
        ->group(function (): void {

            Route::get('/expert-profiles', [
                ExpertApprovalController::class,
                'index',
            ])
                ->middleware([
                    'permission:verifications.view',
                    'throttle:60,1',
                ])
                ->name('expert-profiles.index');

            Route::post('/expert-profiles/{publicId}/approve', [
                ExpertApprovalController::class,
                'approve',
            ])
                ->whereUlid('publicId')
                ->middleware([
                    'permission:verifications.view',
                    'permission:verifications.approve',
                    'throttle:10,1',
                ])
                ->block(60, 10)
                ->name('expert-profiles.approve');

            Route::post('/partners/{publicId}/activate', [
                PartnerActivationController::class,
                'activate',
            ])
                ->whereUlid('publicId')
                ->middleware([
                    'permission:partners.view',
                    'permission:partners.approve',
                    'throttle:10,1',
                ])
                ->block(60, 10)
                ->name('partners.activate');

            Route::post(
                '/partners/{partnerPublicId}/activities/{activityPublicId}/activate',
                [
                    PartnerActivationController::class,
                    'activateActivity',
                ]
            )
                ->whereUlid([
                    'partnerPublicId',
                    'activityPublicId',
                ])
                ->middleware([
                    'permission:partners.view',
                    'permission:partners.approve',
                    'throttle:10,1',
                ])
                ->block(60, 10)
                ->name('partners.activities.activate');
        });
});