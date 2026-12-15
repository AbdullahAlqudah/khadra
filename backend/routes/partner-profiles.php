<?php

use App\Modules\Partners\Http\Controllers\PartnerActivityProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('partners')
    ->name('partners.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
    ])
    ->group(function () {

        Route::prefix(
            '{partnerPublicId}/activities/{activityPublicId}/profiles'
        )
            ->group(function () {

                Route::get('/{profileType}', [
                    PartnerActivityProfileController::class,
                    'show',
                ])
                    ->whereIn('profileType', [
                        'supplier',
                        'nursery',
                        'service_provider',
                    ])
                    ->middleware('throttle:60,1')
                    ->name('activity-profiles.show');

                Route::patch('/{profileType}', [
                    PartnerActivityProfileController::class,
                    'update',
                ])
                    ->whereIn('profileType', [
                        'supplier',
                        'nursery',
                        'service_provider',
                    ])
                    ->middleware('throttle:20,1')
                    ->block(60, 10)
                    ->name('activity-profiles.update');
            });
    });