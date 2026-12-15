<?php

namespace App\Modules\Partners\Http\Controllers;

use App\Modules\Partners\Services\PartnerActivationService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartnerActivationController
{
    public function __construct(
        private readonly PartnerActivationService $activation
    ) {}

    public function activate(
        Request $request,
        string $publicId
    ): JsonResponse {
        return ApiResponse::success(
            $this->activation->activatePartner(
                $request,
                $request->user(),
                $publicId
            ),
            'Partner activated successfully.'
        );
    }

    public function activateActivity(
        Request $request,
        string $partnerPublicId,
        string $activityPublicId
    ): JsonResponse {
        return ApiResponse::success(
            $this->activation->activateActivity(
                $request,
                $request->user(),
                $partnerPublicId,
                $activityPublicId
            ),
            'Partner activity activated successfully.'
        );
    }
}