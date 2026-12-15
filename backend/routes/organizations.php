<?php

use App\Modules\Organizations\Http\Controllers\OrganizationController;
use App\Modules\Organizations\Http\Controllers\OrganizationMembershipController;
use App\Modules\Organizations\Http\Controllers\OrganizationProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('organizations')
    ->name('organizations.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
    ])
    ->group(function () {

        Route::get('/', [
            OrganizationController::class,
            'index',
        ])
            ->middleware('throttle:60,1')
            ->name('index');

        Route::post('/', [
            OrganizationController::class,
            'store',
        ])
            ->middleware('throttle:5,1')
            ->block(60, 10)
            ->name('store');

        Route::post('/invitations/accept', [
            OrganizationMembershipController::class,
            'accept',
        ])
            ->middleware('throttle:5,1')
            ->block(60, 10)
            ->name('invitations.accept');

        Route::prefix('{publicId}')
            ->group(function () {

                Route::get('/', [
                    OrganizationController::class,
                    'show',
                ])
                    ->middleware('throttle:60,1')
                    ->name('show');

                Route::patch('/', [
                    OrganizationProfileController::class,
                    'update',
                ])
                    ->middleware('throttle:10,1')
                    ->block(60, 10)
                    ->name('update');

                Route::get('/members', [
                    OrganizationMembershipController::class,
                    'index',
                ])
                    ->middleware('throttle:60,1')
                    ->name('members.index');

                Route::get('/invitations', [
                    OrganizationMembershipController::class,
                    'invitations',
                ])
                    ->middleware('throttle:60,1')
                    ->name('invitations.index');

                Route::post('/invitations', [
                    OrganizationMembershipController::class,
                    'invite',
                ])
                    ->middleware('throttle:5,1')
                    ->block(60, 10)
                    ->name('invitations.store');

                Route::delete('/invitations/{invitationPublicId}', [
                    OrganizationMembershipController::class,
                    'revoke',
                ])
                    ->middleware('throttle:10,1')
                    ->block(60, 10)
                    ->name('invitations.revoke');

                Route::patch('/members/{memberPublicId}/role', [
                    OrganizationMembershipController::class,
                    'updateRole',
                ])
                    ->middleware('throttle:10,1')
                    ->block(60, 10)
                    ->name('members.update-role');

                Route::delete('/members/{memberPublicId}', [
                    OrganizationMembershipController::class,
                    'remove',
                ])
                    ->middleware('throttle:10,1')
                    ->block(60, 10)
                    ->name('members.remove');
            });
    });