<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Http\Requests\TwoFactorChallengeRequest;
use App\Modules\Identity\Http\Resources\AuthenticatedUserResource;
use App\Modules\Identity\Services\AuthenticationService;
use App\Modules\Identity\Services\TwoFactorChallengeService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController
{
    public function __construct(
        private readonly AuthenticationService $authentication,
        private readonly TwoFactorChallengeService $challengeService
    ) {}

    public function login(
        LoginRequest $request
    ): JsonResponse {
        $result = $this->authentication->login(
            $request,
            $request->validated()
        );

        if ($result['two_factor_required']) {
            return ApiResponse::success(
                [
                    'two_factor_required' => true,
                    'user' => null,
                ],
                'Two-factor authentication is required.',
                202
            );
        }

        return ApiResponse::success([
            'two_factor_required' => false,

            'user' => new AuthenticatedUserResource(
                $result['user']
            ),
        ], 'Login successful.');
    }

    public function challenge(
        TwoFactorChallengeRequest $request
    ): JsonResponse {
        $user = $this->challengeService->challenge(
            $request,
            $request->validated()
        );

        return ApiResponse::success([
            'two_factor_required' => false,

            'user' => new AuthenticatedUserResource(
                $user
            ),
        ], 'Authentication successful.');
    }

    public function me(
        Request $request
    ): JsonResponse {
        return ApiResponse::success(
            new AuthenticatedUserResource(
                $request->user()
            ),
            'Authenticated user retrieved.'
        );
    }

    public function logout(
        Request $request
    ): JsonResponse {
        $this->authentication->logout($request);

        return ApiResponse::success(
            null,
            'Logout successful.'
        );
    }
}