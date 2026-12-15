<?php

use App\Modules\Identity\Verification\Http\Controllers\VerificationRequestController;
use App\Modules\Identity\Verification\Http\Controllers\VerificationDocumentController;
use App\Modules\Identity\Verification\Http\Controllers\VerificationSubmissionController;
use Illuminate\Support\Facades\Route;

Route::prefix('verification')
    ->name('verification.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
    ])
    ->group(function () {

        Route::get('/types', [
            VerificationRequestController::class,
            'types',
        ])
            ->middleware('throttle:60,1,verification-1')
            ->name('types');

        Route::get('/requests', [
            VerificationRequestController::class,
            'index',
        ])
            ->middleware('throttle:60,1,verification-2')
            ->name('requests.index');

        Route::post('/requests', [
            VerificationRequestController::class,
            'store',
        ])
            ->middleware('throttle:10,1,verification-3')
            ->block(60, 10)
            ->name('requests.store');

        Route::prefix('requests/{publicId}')
            ->group(function () {

                Route::get('/', [
                    VerificationRequestController::class,
                    'show',
                ])
                    ->middleware('throttle:60,1,verification-4')
                    ->name('requests.show');

                Route::get('/documents', [
                    VerificationDocumentController::class,
                    'index',
                ])
                    ->middleware('throttle:60,1,verification-5')
                    ->name('documents.index');

                Route::post('/documents', [
                    VerificationDocumentController::class,
                    'store',
                ])
                    ->middleware('throttle:10,1,verification-6')
                    ->block(60, 10)
                    ->name('documents.store');

                Route::delete(
                    '/documents/{documentPublicId}',
                    [
                        VerificationDocumentController::class,
                        'remove',
                    ]
                )
                    ->middleware('throttle:20,1,verification-7')
                    ->block(60, 10)
                    ->name('documents.remove');

                Route::get(
                    '/documents/{documentPublicId}/download',
                    [
                        VerificationDocumentController::class,
                        'download',
                    ]
                )
                    ->middleware('throttle:20,1,verification-8')
                    ->name('documents.download');

                Route::post('/submit', [
                    VerificationSubmissionController::class,
                    'submit',
                ])
                    ->middleware('throttle:5,1,verification-9')
                    ->block(60, 10)
                    ->name('requests.submit');

                Route::post('/cancel', [
                    VerificationSubmissionController::class,
                    'cancel',
                ])
                    ->middleware('throttle:5,1,verification-10')
                    ->block(60, 10)
                    ->name('requests.cancel');
            });
    });
