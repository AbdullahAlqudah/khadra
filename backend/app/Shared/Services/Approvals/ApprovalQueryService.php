<?php

namespace App\Shared\Services\Approvals;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder;
class ApprovalQueryService
{
    public function __construct(
        private readonly ApprovalAuthorizationService $authorization
    ) {}

    public function myRequests(
        User $actor,
        ?string $status = null
    ): LengthAwarePaginator {
        return DB::table('approval_requests as requests')
            ->join(
                'approval_workflow_versions as versions',
                'versions.id',
                '=',
                'requests.approval_workflow_version_id'
            )
            ->join(
                'approval_workflows as workflows',
                'workflows.id',
                '=',
                'versions.approval_workflow_id'
            )
            ->where(
                'requests.requested_by_user_id',
                $actor->id
            )
            ->when(
                $status !== null,
                fn (Builder $query) => $query->where(
                    'requests.status',
                    $status
                )
            )
            ->select([
                'requests.public_id',
                'requests.request_number',
                'requests.subject_type',
                'requests.status',
                'requests.amount',
                'requests.currency_id',
                'requests.submitted_at',
                'requests.resolved_at',
                'requests.expires_at',
                'workflows.code as workflow_code',
                'workflows.name_ar as workflow_name_ar',
                'workflows.name_en as workflow_name_en',
            ])
            ->orderByDesc('requests.id')
            ->paginate(20);
    }

    public function reviewQueue(
        User $actor
    ): LengthAwarePaginator {
        abort_unless(
            $actor->can('approvals.view')
            && $actor->can('approvals.approve'),
            403
        );

        $roleIds = $actor->roles()
            ->pluck('roles.id')
            ->all();

        $permissionIds = $actor->getAllPermissions()
            ->pluck('id')
            ->all();

        return DB::table('approval_requests as requests')
            ->join(
                'approval_request_steps as steps',
                'steps.approval_request_id',
                '=',
                'requests.id'
            )
            ->join(
                'approval_workflow_steps as definitions',
                'definitions.id',
                '=',
                'steps.approval_workflow_step_id'
            )
            ->where('requests.status', 'under_review')
            ->where('steps.status', 'pending')
            ->whereColumn(
                'definitions.approval_workflow_version_id',
                'requests.approval_workflow_version_id'
            )
            ->where('definitions.scope_type', 'global')
            ->where(
                'requests.requested_by_user_id',
                '!=',
                $actor->id
            )
            ->where(function (Builder $query) use ($actor): void {
                $query->whereNull('steps.assigned_to_user_id')
                    ->orWhere(
                        'steps.assigned_to_user_id',
                        $actor->id
                    );
            })
            ->where(function (Builder $query) use ($roleIds): void {
                $query->whereNull('definitions.required_role_id')
                    ->orWhereIn(
                        'definitions.required_role_id',
                        $roleIds
                    );
            })
            ->where(function (Builder $query) use ($permissionIds): void {
                $query->whereNull(
                    'definitions.required_permission_id'
                )->orWhereIn(
                    'definitions.required_permission_id',
                    $permissionIds
                );
            })
            ->where(function (Builder $query): void {
                $query->whereNotNull(
                    'definitions.required_role_id'
                )->orWhereNotNull(
                    'definitions.required_permission_id'
                );
            })
            ->where(function (Builder $query): void {
                $query->whereNull('requests.expires_at')
                    ->orWhere(
                        'requests.expires_at',
                        '>',
                        now()
                    );
            })
            ->where(function (Builder $query): void {
                $query->whereNull('steps.due_at')
                    ->orWhere('steps.due_at', '>', now());
            })
            ->whereNotExists(function (Builder $query) use ($actor): void {
                $query->selectRaw('1')
                    ->from('approval_decisions')
                    ->whereColumn(
                        'approval_decisions.approval_request_step_id',
                        'steps.id'
                    )
                    ->where(
                        'approval_decisions.decided_by_user_id',
                        $actor->id
                    );
            })
            ->select([
                'requests.public_id',
                'requests.request_number',
                'requests.subject_type',
                'requests.status',
                'requests.amount',
                'requests.currency_id',
                'requests.submitted_at',
                'steps.step_order',
                'steps.required_approvals',
                'steps.due_at',
                'definitions.name_ar as step_name_ar',
                'definitions.name_en as step_name_en',
            ])
            ->orderBy('requests.submitted_at')
            ->paginate(20);
    }

    public function show(
        User $actor,
        string $publicId
    ): array {
        $approval = DB::table('approval_requests')
            ->where('public_id', $publicId)
            ->first();

        abort_unless($approval, 404);

        $isRequester =
            (int) $approval->requested_by_user_id
            === (int) $actor->id;

        $currentStep = DB::table(
            'approval_request_steps as steps'
        )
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
            ->select([
                'steps.*',
                'definitions.required_role_id',
                'definitions.required_permission_id',
                'definitions.scope_type',
            ])
            ->first();

        $canReview = $currentStep !== null
            && $this->authorization->canDecide(
                $actor,
                $approval,
                $currentStep
            );

        abort_unless(
            $isRequester || $canReview,
            404
        );

        $steps = DB::table(
            'approval_request_steps as steps'
        )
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
            ->select([
                'steps.step_order',
                'steps.status',
                'steps.required_approvals',
                'steps.started_at',
                'steps.completed_at',
                'steps.due_at',
                'definitions.name_ar',
                'definitions.name_en',
            ])
            ->orderBy('steps.step_order')
            ->get();

        $decisions = DB::table(
            'approval_decisions as decisions'
        )
            ->join(
                'approval_request_steps as steps',
                'steps.id',
                '=',
                'decisions.approval_request_step_id'
            )
            ->where(
                'steps.approval_request_id',
                $approval->id
            )
            ->select([
                'steps.step_order',
                'decisions.decision',
                'decisions.notes',
                'decisions.decided_at',
            ])
            ->orderBy('decisions.decided_at')
            ->get();

        $canDecide = $canReview
            && $approval->status === 'under_review'
            && (
                $approval->expires_at === null
                || now()->lessThan($approval->expires_at)
            )
            && (
                $currentStep->due_at === null
                || now()->lessThan($currentStep->due_at)
            )
            && !DB::table('approval_decisions')
                ->where(
                    'approval_request_step_id',
                    $currentStep->id
                )
                ->where('decided_by_user_id', $actor->id)
                ->exists();

        return [
            'public_id' => $approval->public_id,
            'request_number' => $approval->request_number,
            'subject_type' => $approval->subject_type,
            'status' => $approval->status,
            'amount' => $approval->amount,
            'currency_id' => $approval->currency_id,
            'reason' => $approval->reason,
            'submitted_at' => $approval->submitted_at,
            'resolved_at' => $approval->resolved_at,
            'expires_at' => $approval->expires_at,
            'can_decide' => $canDecide,
            'steps' => $steps,
            'decisions' => $decisions,
        ];
    }
}
