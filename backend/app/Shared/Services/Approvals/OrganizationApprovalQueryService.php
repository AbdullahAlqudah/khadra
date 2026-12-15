<?php

namespace App\Shared\Services\Approvals;

use App\Models\User;
use App\Shared\Services\Authorization\OrganizationRoleService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class OrganizationApprovalQueryService
{
    public function __construct(
        private readonly OrganizationRoleService $roles
    ) {}

    public function reviewQueue(
        User $actor,
        string $organizationPublicId
    ): LengthAwarePaginator {
        $organization = DB::table('organizations')
            ->where('public_id', $organizationPublicId)
            ->where('status', 'active')
            ->where('verification_status', 'verified')
            ->whereNull('deleted_at')
            ->first();

        abort_unless($organization, 404);

        $organizationId = (int) $organization->id;

        $roleIds = $this->roles
            ->roles($actor, $organizationId)
            ->pluck('id')
            ->all();

        $permissions = $this->roles->permissions(
            $actor,
            $organizationId
        );

        abort_unless(
            in_array('approvals.view', $permissions, true)
            && in_array('approvals.approve', $permissions, true),
            403
        );

        $permissionIds = DB::table('permissions')
            ->where('guard_name', 'web')
            ->whereIn('name', $permissions)
            ->pluck('id')
            ->all();

        $now = now();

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
            ->where(
                'requests.organization_id',
                $organizationId
            )
            ->where('requests.status', 'under_review')
            ->where('steps.status', 'pending')
            ->where('definitions.scope_type', 'organization')
            ->whereColumn(
                'definitions.approval_workflow_version_id',
                'requests.approval_workflow_version_id'
            )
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
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('requests.expires_at')
                    ->orWhere(
                        'requests.expires_at',
                        '>',
                        $now
                    );
            })
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('steps.due_at')
                    ->orWhere('steps.due_at', '>', $now);
            })
            ->whereNotExists(
                function (Builder $query) use ($actor): void {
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
                }
            )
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
            ->orderBy('requests.id')
            ->paginate(20);
    }
}