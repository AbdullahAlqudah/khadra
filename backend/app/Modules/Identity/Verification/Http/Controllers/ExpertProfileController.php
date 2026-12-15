<?php

namespace App\Modules\Identity\Verification\Http\Controllers;

use App\Modules\Identity\Verification\Http\Requests\SaveExpertProfileRequest;
use App\Modules\Identity\Verification\Services\ExpertProfileService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExpertProfileController
{
    public function __construct(
        private readonly ExpertProfileService $profiles
    ) {}

    public function show(
        Request $request
    ): JsonResponse {
        return ApiResponse::success(
            $this->profiles->show(
                $request->user()
            ),
            'Expert profile retrieved successfully.'
        );
    }

    public function save(
        SaveExpertProfileRequest $request
    ): JsonResponse {
        return ApiResponse::success(
            $this->profiles->save(
                $request,
                $request->user(),
                $request->validated()
            ),
            'Expert profile saved successfully.'
        );
    }
}