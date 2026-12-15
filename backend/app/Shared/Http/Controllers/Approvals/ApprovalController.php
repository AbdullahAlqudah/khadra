<?php

namespace App\Shared\Http\Controllers\Approvals;

use App\Shared\Enums\Approvals\ApprovalDecision;
use App\Shared\Enums\Approvals\ApprovalStatus;
use App\Shared\Http\Requests\Approvals\SubmitApprovalDecisionRequest;
use App\Shared\Http\Responses\ApiResponse;
use App\Shared\Services\Approvals\ApprovalDecisionService;
use App\Shared\Services\Approvals\ApprovalQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApprovalController
{
    public function __construct(
        private readonly ApprovalQueryService $queries,
        private readonly ApprovalDecisionService $decisions
    ) {}

    public function myRequests(
        Request $request
    ): JsonResponse {
        $data = $request->validate([
            'status' => [
                'nullable',
                Rule::enum(ApprovalStatus::class),
            ],
        ]);

        return ApiResponse::success(
            $this->queries->myRequests(
                $request->user(),
                $data['status'] ?? null
            )
        );
    }

    public function reviewQueue(
        Request $request
    ): JsonResponse {
        return ApiResponse::success(
            $this->queries->reviewQueue(
                $request->user()
            )
        );
    }

    public function show(
        Request $request,
        string $publicId
    ): JsonResponse {
        return ApiResponse::success(
            $this->queries->show(
                $request->user(),
                $publicId
            )
        );
    }

    public function decide(
        SubmitApprovalDecisionRequest $request,
        string $publicId
    ): JsonResponse {
        $data = $request->validated();

        $approval = $this->decisions->decide(
            $request,
            $request->user(),
            $publicId,
            ApprovalDecision::from($data['decision']),
            $data['notes'] ?? null
        );

        return ApiResponse::success(
            [
                'public_id' => $approval->public_id,
                'request_number' => $approval->request_number,
                'status' => $approval->status,
                'resolved_at' => $approval->resolved_at,
            ],
            'Approval decision recorded successfully.'
        );
    }
}