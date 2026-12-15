<?php

namespace App\Modules\Partners\Http\Controllers;

use App\Modules\Partners\Services\PartnerActivityProfileService;
use App\Modules\Partners\Http\Requests\UpdateActivityProfileRequest;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PartnerActivityProfileController
{
    public function __construct(
        private readonly PartnerActivityProfileService $profiles
    ) {}

    public function show(
        Request $request,
        string $partnerPublicId,
        string $activityPublicId,
        string $profileType
    ): JsonResponse {
        return ApiResponse::success(
            $this->profiles->show(
                $request->user(),
                $partnerPublicId,
                $activityPublicId,
                $profileType
            ),
            'Activity profile retrieved successfully.'
        );
    }

    public function update(
        UpdateActivityProfileRequest $request,
        string $partnerPublicId,
        string $activityPublicId,
        string $profileType
    ): JsonResponse {
        return ApiResponse::success(
            $this->profiles->update(
                $request,
                $request->user(),
                $partnerPublicId,
                $activityPublicId,
                $profileType,
                $request->validated()
            ),
            'Activity profile updated successfully.'
        );
    }
}