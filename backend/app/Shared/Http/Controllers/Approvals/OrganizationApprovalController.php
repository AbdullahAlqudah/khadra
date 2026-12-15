<?php

namespace App\Shared\Http\Controllers\Approvals;

use App\Models\User;
use App\Shared\Enums\Approvals\ApprovalDecision;
use App\Shared\Http\Requests\Approvals\SubmitApprovalDecisionRequest;
use App\Shared\Http\Responses\ApiResponse;
use App\Shared\Services\Approvals\ApprovalDecisionService;
use App\Shared\Services\Approvals\ApprovalQueryService;
use App\Shared\Services\Approvals\OrganizationApprovalQueryService;
use App\Shared\Services\Authorization\OrganizationRoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrganizationApprovalController
{
    public function __construct(
        private readonly OrganizationApprovalQueryService $approvals,
        private readonly ApprovalQueryService $queries,
        private readonly ApprovalDecisionService $decisions,
        private readonly OrganizationRoleService $roles
    ) {}

    public function reviewQueue(
        Request $request,
        string $organizationPublicId
    ): JsonResponse {
        return ApiResponse::success(
            $this->approvals->reviewQueue(
                $request->user(),
                $organizationPublicId
            )
        );
    }

    public function show(
        Request $request,
        string $organizationPublicId,
        string $publicId
    ): JsonResponse {
        $this->authorizeOrganizationRequest(
            $request->user(),
            $organizationPublicId,
            $publicId
        );

        return ApiResponse::success(
            $this->queries->show(
                $request->user(),
                $publicId
            )
        );
    }

    public function decide(
        SubmitApprovalDecisionRequest $request,
        string $organizationPublicId,
        string $publicId
    ): JsonResponse {
        $data = $request->validated();

        $result = DB::transaction(function () use (
            $request,
            $organizationPublicId,
            $publicId,
            $data
        ): object {
            $actor = User::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorizeOrganizationRequest(
                $actor,
                $organizationPublicId,
                $publicId,
                true
            );

            return $this->decisions->decide(
                $request,
                $actor,
                $publicId,
                ApprovalDecision::from($data['decision']),
                $data['notes'] ?? null
            );
        }, 3);

        return ApiResponse::success([
            'public_id' => $result->public_id,
            'request_number' => $result->request_number,
            'status' => $result->status,
            'resolved_at' => $result->resolved_at,
            'updated_at' => $result->updated_at,
        ], 'Approval decision recorded successfully.');
    }

    private function authorizeOrganizationRequest(
        User $actor,
        string $organizationPublicId,
        string $publicId,
        bool $lock = false
    ): void {
        $organization = DB::table('organizations')
            ->where('public_id', $organizationPublicId)
            ->where('status', 'active')
            ->where('verification_status', 'verified')
            ->whereNull('deleted_at')
            ->first();

        abort_unless($organization, 404);

        $organizationId = (int) $organization->id;

        abort_unless(
            $this->roles->hasPermission(
                $actor,
                $organizationId,
                'approvals.view'
            )
            && $this->roles->hasPermission(
                $actor,
                $organizationId,
                'approvals.approve'
            ),
            404
        );

        $query = DB::table('approval_requests')
            ->where('public_id', $publicId)
            ->where('organization_id', $organizationId);

        if ($lock) {
            $query->lockForUpdate();
        }

        $approval = $query->first();

        abort_unless($approval, 404);

        $step = DB::table('approval_request_steps as steps')
            ->join(
                'approval_workflow_steps as definitions',
                'definitions.id',
                '=',
                'steps.approval_workflow_step_id'
            )
            ->where(
                'steps.approval_request_id',
                $approval->id
            )
            ->where(
                'definitions.approval_workflow_version_id',
                $approval->approval_workflow_version_id
            )
            ->where('steps.status', 'pending')
            ->where('definitions.scope_type', 'organization')
            ->first();

        abort_unless($step, 404);
    }
}