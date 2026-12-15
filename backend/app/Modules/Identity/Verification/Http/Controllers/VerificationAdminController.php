<?php

namespace App\Modules\Identity\Verification\Http\Controllers;

use App\Modules\Identity\Verification\Http\Requests\ReviewVerificationRequest;
use App\Modules\Identity\Verification\Services\VerificationReviewService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class VerificationAdminController
{
    public function __construct(
        private readonly VerificationReviewService $reviews
    ) {}

    public function index(
        Request $request
    ): JsonResponse {
        $data = $request->validate([
            'target_type' => [
                'nullable',
                'required_with:target_public_id',
                Rule::in(['user', 'organization', 'partner', 'partner_activity']),
            ],
            'target_public_id' => [
                'nullable',
                'required_with:target_type',
                'ulid',
            ],
            'status' => [
                'nullable',
                Rule::in([
                    'submitted',
                    'under_review',
                    'changes_requested',
                    'approved',
                    'rejected',
                    'cancelled',
                    'expired',
                ]),
            ],
        ]);

        $requests = $this->reviews->index(
            $request->user(),
            $data['status'] ?? null,
            $data['target_type'] ?? null,
            $data['target_public_id'] ?? null
        );

        return ApiResponse::success(
            $requests,
            'Verification requests retrieved successfully.'
        );
    }

    public function show(
        Request $request,
        string $publicId
    ): JsonResponse {
        return ApiResponse::success(
            $this->reviews->show(
                $request->user(),
                $publicId
            )
        );
    }

    public function claim(
        Request $request,
        string $publicId
    ): JsonResponse {
        return ApiResponse::success(
            $this->reviews->claim(
                $request,
                $request->user(),
                $publicId
            ),
            'Verification request assigned successfully.'
        );
    }

    public function decide(
        ReviewVerificationRequest $request,
        string $publicId
    ): JsonResponse {
        return ApiResponse::success(
            $this->reviews->decide(
                $request,
                $request->user(),
                $publicId,
                $request->validated()
            ),
            'Verification decision recorded successfully.'
        );
    }
}