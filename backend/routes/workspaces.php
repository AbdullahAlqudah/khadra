<?php

use App\Shared\Http\Controllers\Authorization\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::prefix('workspaces')
    ->name('workspaces.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'throttle:60,1',
    ])
    ->group(function (): void {

        Route::get('/', [
            WorkspaceController::class,
            'index',
        ])->name('index');

        Route::get('/{key}', [
            WorkspaceController::class,
            'show',
        ])
            ->where(
                'key',
                '(customer|partner|employee):(?i:[0-9A-HJKMNP-TV-Z]{26})|admin:global'
            )
            ->name('show');
    });
