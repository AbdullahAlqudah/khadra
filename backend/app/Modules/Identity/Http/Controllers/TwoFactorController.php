<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Http\Requests\TwoFactorSetupRequest;
use App\Modules\Identity\Http\Requests\TwoFactorConfirmRequest;
use App\Modules\Identity\Http\Requests\TwoFactorManagementRequest;
use App\Modules\Identity\Services\TwoFactorManagementService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TwoFactorController
{
    public function __construct(
        private readonly TwoFactorManagementService $twoFactor
    ) {}

    public function status(
        Request $request
    ): JsonResponse {
        return ApiResponse::success(
            $this->twoFactor->status(
                $request->user()
            )
        );
    }

    public function setup(
        TwoFactorSetupRequest $request
    ): JsonResponse {
        $data = $request->validated();

        return ApiResponse::success(
            $this->twoFactor->setup(
                $request,
                $request->user(),
                $data['password']
            ),
            'Two-factor setup initiated.'
        );
    }

    public function confirm(
        TwoFactorConfirmRequest $request
    ): JsonResponse {
        $data = $request->validated();

        return ApiResponse::success(
            $this->twoFactor->confirm(
                $request,
                $request->user(),
                $data['password'],
                $data['code']
            ),
            'Two-factor authentication enabled.'
        );
    }

    public function regenerateRecoveryCodes(
        TwoFactorManagementRequest $request
    ): JsonResponse {
        return ApiResponse::success(
            $this->twoFactor->regenerateRecoveryCodes(
                $request,
                $request->user(),
                $request->validated()
            ),
            'Recovery codes regenerated.'
        );
    }

    public function disable(
        TwoFactorManagementRequest $request
    ): JsonResponse {
        $this->twoFactor->disable(
            $request,
            $request->user(),
            $request->validated()
        );

        return ApiResponse::success(
            null,
            'Two-factor authentication disabled.'
        );
    }
}