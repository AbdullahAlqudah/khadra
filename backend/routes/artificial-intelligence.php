<?php

use App\Modules\ArtificialIntelligence\Http\Controllers\AiController;
use Illuminate\Support\Facades\Route;

Route::prefix('ai')
    ->name('ai.')
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'throttle:30,1,khadra-ai-user:',
    ])
    ->group(function (): void {

        Route::get('/status', [AiController::class, 'status'])
            ->name('status');

        Route::get('/conversations', [AiController::class, 'conversations'])
            ->name('conversations.index');

        Route::post('/conversations', [AiController::class, 'createConversation'])
            ->middleware('throttle:5,1,khadra-ai-conversation-create:')
            ->name('conversations.store');

        Route::get('/conversations/{conversation}/messages', [
            AiController::class, 'messages',
        ])->whereUlid('conversation')->name('messages.index');

        Route::post('/conversations/{conversation}/messages', [
            AiController::class, 'send',
        ])->whereUlid('conversation')
          ->middleware('throttle:5,1,khadra-ai-chat:')
          ->name('messages.store');

        Route::post('/conversations/{conversation}/archive', [
            AiController::class, 'archive',
        ])->whereUlid('conversation')->name('conversations.archive');

        Route::get('/diagnoses', [AiController::class, 'diagnoses'])
            ->name('diagnoses.index');

        Route::post('/diagnoses', [AiController::class, 'createDiagnosis'])
            ->middleware('throttle:3,1,khadra-ai-upload:')
            ->name('diagnoses.store');

        Route::get('/diagnoses/{diagnosis}', [AiController::class, 'diagnosis'])
            ->whereUlid('diagnosis')->name('diagnoses.show');

        Route::post('/diagnoses/{diagnosis}/analyze', [AiController::class, 'analyze'])
            ->whereUlid('diagnosis')->middleware('throttle:3,1,khadra-ai-analysis:')->name('diagnoses.analyze');

        Route::get('/diagnoses/{diagnosis}/attempts', [AiController::class, 'diagnosisAttempts'])
            ->whereUlid('diagnosis')->name('diagnoses.attempts');

        Route::get('/diagnoses/{diagnosis}/image', [AiController::class, 'image'])
            ->whereUlid('diagnosis')->name('diagnoses.image');
    });

Route::get('admin/ai/overview', [AiController::class, 'overview'])
    ->middleware([
        'stateful.session',
        'sensitive.no-cache',
        'auth:web',
        'session.security',
        'account.active',
        'admin.2fa',
        'role:super_admin',
        'throttle:30,1,khadra-ai-admin:',
    ])
    ->name('admin.ai.overview');