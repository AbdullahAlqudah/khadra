<?php

namespace App\Modules\Identity\Verification\Http\Controllers;

use App\Modules\Identity\Verification\Services\VerificationRequestService;
use App\Modules\Identity\Verification\Http\Requests\CreateVerificationRequest;
use App\Modules\Identity\Verification\Http\Resources\VerificationRequestResource;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class VerificationRequestController
{
    public function __construct(
        private readonly VerificationRequestService $verification
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'target_type' => [
                'nullable',
                'required_with:target_public_id',
                'in:user,organization,partner,partner_activity',
            ],
            'target_public_id' => [
                'nullable',
                'required_with:target_type',
                'ulid',
            ],
        ]);

        $result = $this->verification->index(
            $request->user(),
            $filters['target_type'] ?? null,
            $filters['target_public_id'] ?? null
        );

        return ApiResponse::success(
            [
                'items' =>
                VerificationRequestResource::collection(
                    $result['items']
                )->resolve($request),

                'next_cursor' =>
                $result['next_cursor'],

                'previous_cursor' =>
                $result['previous_cursor'],
            ],
            'Verification requests retrieved successfully.'
        );
    }

    public function types(): JsonResponse
    {
        return ApiResponse::success(
            $this->verification->types(),
            'Verification types retrieved successfully.'
        );
    }

    public function store(
        CreateVerificationRequest $request
    ): JsonResponse {
        $verification = $this->verification->create(
            $request,
            $request->user(),
            $request->validated()
        );

        return ApiResponse::success(
            new VerificationRequestResource(
                $verification
            ),
            'Verification draft created successfully.',
            201
        );
    }

    public function show(
        Request $request,
        string $publicId
    ): JsonResponse {
        $verification = $this->verification->show(
            $request->user(),
            $publicId
        );

        return ApiResponse::success(
            new VerificationRequestResource(
                $verification
            ),
            'Verification request retrieved successfully.'
        );
    }
}
