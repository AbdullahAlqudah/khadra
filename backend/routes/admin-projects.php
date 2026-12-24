<?php

use App\Modules\Projects\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/projects')
    ->name('admin.projects.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'throttle:60,1,khadra-mega68-admin-projects-1:',
    ])->group(function (): void {
        Route::get('/', [ProjectController::class, 'index'])
            ->name('index');

        Route::post('/', [ProjectController::class, 'store'])
            ->middleware('throttle:10,1,khadra-mega68-admin-projects-2:')
            ->name('store');

        Route::get('/{project}', [ProjectController::class, 'show'])
            ->whereUlid('project')->name('show');

        Route::get('/{project}/material-readiness', [
            \App\Modules\Services\Http\Controllers\ServiceExecutionController::class,
            'materials',
        ])->whereUlid('project')->middleware([
            'permission:projects.view',
            'permission:inventory.view',
        ])->name('material-readiness');

        Route::get('/{project}/options', [ProjectController::class, 'options'])
            ->whereUlid('project')->name('options');

        Route::post('/{project}/actions/{action}', [ProjectController::class, 'action'])
            ->whereUlid('project')
            ->whereIn('action', [
                'phase', 'task', 'task-status', 'team',
                'assignment', 'material', 'expense', 'status', 'note',
            ])
            ->middleware('throttle:20,1,khadra-mega68-admin-projects-3:')
            ->name('action');
    });