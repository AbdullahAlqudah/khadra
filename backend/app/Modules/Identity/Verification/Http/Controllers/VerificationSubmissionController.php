<?php

namespace App\Modules\Identity\Verification\Http\Controllers;

use App\Modules\Identity\Verification\Services\VerificationSubmissionService;
use App\Modules\Identity\Verification\Http\Resources\VerificationRequestResource;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class VerificationSubmissionController
{
    public function __construct(
        private readonly VerificationSubmissionService $submissions
    ) {}

    public function submit(
        Request $request,
        string $publicId
    ): JsonResponse {
        $verification = $this->submissions->submit(
            $request,
            $request->user(),
            $publicId
        );

        return ApiResponse::success(
            new VerificationRequestResource(
                $verification
            ),
            'Verification request submitted successfully.'
        );
    }

    public function cancel(
        Request $request,
        string $publicId
    ): JsonResponse {
        $verification = $this->submissions->cancel(
            $request,
            $request->user(),
            $publicId
        );

        return ApiResponse::success(
            new VerificationRequestResource(
                $verification
            ),
            'Verification request cancelled successfully.'
        );
    }
}