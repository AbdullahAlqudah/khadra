<?php

use App\Modules\Workforce\Http\Controllers\Admin\AdminTeamController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/workforce/organizations/{organization:public_id}/teams')
    ->name('admin.workforce.teams.')
    ->whereUlid(['organization', 'teamPublicId'])
    ->middleware([
        'stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security',
        'account.active', 'admin.2fa', 'role:admin|super_admin', 'permission:teams.view', 'throttle:60,1',
    ])
    ->group(function (): void {
        Route::get('/', [AdminTeamController::class, 'index'])->name('index');
        Route::get('/departments', [AdminTeamController::class, 'departments'])
            ->middleware('permission:teams.create')->name('departments');
        Route::post('/', [AdminTeamController::class, 'store'])
            ->middleware(['permission:teams.create', 'throttle:10,1,team-write:'])->name('store');
        Route::get('/{teamPublicId}/members', [AdminTeamController::class, 'members'])->name('members.index');
        Route::post('/{teamPublicId}/members', [AdminTeamController::class, 'join'])
            ->middleware(['permission:teams.update', 'throttle:10,1,team-write:'])->name('members.join');
        Route::patch('/{teamPublicId}/members/{memberId}/end', [AdminTeamController::class, 'end'])
            ->whereNumber('memberId')
            ->middleware(['permission:teams.update', 'throttle:10,1,team-write:'])->name('members.end');
    });
