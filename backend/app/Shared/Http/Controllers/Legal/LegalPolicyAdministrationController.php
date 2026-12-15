<?php

namespace App\Shared\Http\Controllers\Legal;

use App\Shared\Http\Requests\Legal\StoreLegalPolicyVersionRequest;
use App\Shared\Http\Responses\ApiResponse;
use App\Shared\Services\Legal\LegalPolicyAdministrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LegalPolicyAdministrationController
{
    public function __construct(
        private readonly LegalPolicyAdministrationService $administration
    ) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success(
            $this->administration->index()
        );
    }

    public function show(string $code): JsonResponse
    {
        return ApiResponse::success(
            $this->administration->show($code)
        );
    }

    public function store(
        StoreLegalPolicyVersionRequest $request
    ): JsonResponse {
        return ApiResponse::success(
            $this->administration->store(
                $request,
                $request->user(),
                $request->validated()
            ),
            'Legal policy draft created successfully.',
            201
        );
    }

    public function publish(
        Request $request,
        string $publicId
    ): JsonResponse {
        return ApiResponse::success(
            $this->administration->publish(
                $request,
                $request->user(),
                $publicId
            ),
            'Legal policy published successfully.'
        );
    }
}