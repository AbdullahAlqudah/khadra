<?php

use App\Modules\Identity\Verification\Http\Controllers\ProfessionalQualificationController;
use App\Modules\Identity\Verification\Http\Controllers\VerificationDocumentManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'stateful.session',
    'sensitive.no-cache',
    'auth:web',
    'session.security',
    'account.active',
])->group(function () {

    Route::delete(
        '/verification/requests/{publicId}/documents/{documentPublicId}',
        [
            VerificationDocumentManagementController::class,
            'destroy',
        ]
    )
        ->middleware('throttle:10,1,verification-management-1')
        ->block(60, 10)
        ->name('verification.documents.destroy');

    Route::prefix('qualifications')
        ->name('qualifications.')
        ->group(function () {

            Route::get('/', [
                ProfessionalQualificationController::class,
                'index',
            ])
                ->middleware('throttle:60,1,verification-management-2')
                ->name('index');

            Route::post('/', [
                ProfessionalQualificationController::class,
                'store',
            ])
                ->middleware('throttle:10,1,verification-management-3')
                ->block(60, 10)
                ->name('store');

            Route::get('/specializations', [
                ProfessionalQualificationController::class,
                'specializations',
            ])
                ->middleware('throttle:60,1,verification-management-4')
                ->name('specializations');

            Route::post('/{publicId}/verification', [
                ProfessionalQualificationController::class,
                'requestVerification',
            ])
                ->middleware('throttle:5,1,verification-management-5')
                ->block(60, 10)
                ->name('verification.store');
        });

    Route::prefix('admin/verification/requests')
        ->name('admin.verification.')
        ->middleware([
            'role:admin|super_admin',
            'admin.2fa',
            'permission:verifications.view',
            'permission:verifications.approve',
        ])
        ->group(function () {

            Route::get(
                '/{publicId}/documents/{documentPublicId}/download',
                [
                    VerificationDocumentManagementController::class,
                    'reviewerDownload',
                ]
            )
                ->middleware('throttle:20,1,verification-management-6')
                ->name('documents.download');

            Route::post('/{publicId}/release', [
                VerificationDocumentManagementController::class,
                'releaseReviewer',
            ])
                ->middleware('throttle:10,1,verification-management-7')
                ->block(60, 10)
                ->name('requests.release');
        });
});