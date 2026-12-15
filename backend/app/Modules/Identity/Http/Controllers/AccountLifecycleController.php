<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Http\Requests\AccountEmailRequest;
use App\Modules\Identity\Http\Requests\ChangePasswordRequest;
use App\Modules\Identity\Http\Requests\ResetPasswordRequest;
use App\Modules\Identity\Services\AccountLifecycleService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountLifecycleController
{
    public function __construct(
        private readonly AccountLifecycleService $accounts
    ) {}

    public function verifyEmail(
        Request $request,
        string $publicId,
        string $hash
    ): JsonResponse|RedirectResponse {
        $this->accounts->verifyEmail(
            $request,
            $publicId,
            $hash
        );

        if ($request->expectsJson()) {
            return ApiResponse::success(
                null,
                'Email verified successfully.'
            );
        }

        return redirect()->away(
            rtrim(
                config('app.frontend_url', 'http://localhost:5173'),
                '/'
            ) . '/auth/login?email_verified=1'
        );
    }

    public function resendVerification(
        AccountEmailRequest $request
    ): JsonResponse {
        $this->accounts->resendVerification(
            $request->validated('email')
        );

        return ApiResponse::success(
            null,
            'If the account requires verification, an email will be sent.'
        );
    }

    public function forgotPassword(
        AccountEmailRequest $request
    ): JsonResponse {
        $this->accounts->forgotPassword(
            $request->validated('email')
        );

        return ApiResponse::success(
            null,
            'If an eligible account exists, a password reset email will be sent.'
        );
    }

    public function resetPassword(
        ResetPasswordRequest $request
    ): JsonResponse {
        $this->accounts->resetPassword(
            $request,
            $request->validated()
        );

        return ApiResponse::success(
            [
                'reauthentication_required' => true,
            ],
            'Password reset successfully.'
        );
    }

    public function changePassword(
        ChangePasswordRequest $request
    ): JsonResponse {
        $this->accounts->changePassword(
            $request,
            $request->user(),
            $request->validated()
        );

        return ApiResponse::success(
            [
                'reauthentication_required' => true,
            ],
            'Password changed successfully.'
        );
    }
}