<?php

namespace App\Shared\Http\Controllers\Approvals;

use App\Shared\Http\Requests\Approvals\StoreApprovalWorkflowRequest;
use App\Shared\Http\Responses\ApiResponse;
use App\Shared\Services\Approvals\ApprovalConfigurationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApprovalConfigurationController
{
    public function __construct(
        private readonly ApprovalConfigurationService $configuration
    ) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success(
            $this->configuration->index()
        );
    }

    public function show(string $code): JsonResponse
    {
        return ApiResponse::success(
            $this->configuration->show($code)
        );
    }

    public function store(
        StoreApprovalWorkflowRequest $request
    ): JsonResponse {
        return ApiResponse::success(
            $this->configuration->store(
                $request,
                $request->user(),
                $request->validated()
            ),
            'Workflow draft created successfully.',
            201
        );
    }

    public function publish(
        Request $request,
        string $code,
        int $version
    ): JsonResponse {
        return ApiResponse::success(
            $this->configuration->publish(
                $request,
                $request->user(),
                $code,
                $version
            ),
            'Workflow version published successfully.'
        );
    }

    public function discardDraft(
        Request $request,
        string $code,
        int $version
    ): JsonResponse {
        $this->configuration->discardDraft(
            $request,
            $request->user(),
            $code,
            $version
        );

        return ApiResponse::success(
            null,
            'Workflow draft discarded successfully.'
        );
    }
}