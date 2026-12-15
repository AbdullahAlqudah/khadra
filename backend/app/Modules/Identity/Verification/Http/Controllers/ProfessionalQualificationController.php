<?php

namespace App\Modules\Identity\Verification\Http\Controllers;

use App\Modules\Identity\Verification\Http\Requests\StoreQualificationRequest;
use App\Modules\Identity\Verification\Services\ProfessionalQualificationService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfessionalQualificationController
{
    public function __construct(
        private readonly ProfessionalQualificationService $qualifications
    ) {}

    public function index(
        Request $request
    ): JsonResponse {
        return ApiResponse::success(
            $this->qualifications->index(
                $request->user()
            )
        );
    }

    public function store(
        StoreQualificationRequest $request
    ): JsonResponse {
        return ApiResponse::success(
            $this->qualifications->store(
                $request,
                $request->user(),
                $request->validated()
            ),
            'Qualification created successfully.',
            201
        );
    }

    public function requestVerification(
        Request $request,
        string $publicId
    ): JsonResponse {
        return ApiResponse::success(
            $this->qualifications->requestVerification(
                $request,
                $request->user(),
                $publicId
            ),
            'Qualification verification request created.',
            201
        );
    }

    public function specializations(): JsonResponse
    {
        return ApiResponse::success(
            $this->qualifications->specializations()
        );
    }
}