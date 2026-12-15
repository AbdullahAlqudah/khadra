<?php

namespace App\Shared\Services\Approvals;

use App\Models\User;
use App\Shared\Services\Authorization\OrganizationRoleService;
use Illuminate\Support\Facades\DB;

class ApprovalAuthorizationService
{
    public function __construct(
        private readonly OrganizationRoleService $organizationRoles
    ) {}

    public function canDecide(
        User $actor,
        object $approval,
        object $step
    ): bool {
        if (
            !$actor->isActive()
            || $actor->email_verified_at === null
        ) {
            return false;
        }

        if (
            (int) $approval->requested_by_user_id
            === (int) $actor->id
        ) {
            return false;
        }

        if (
            $step->assigned_to_user_id !== null
            && (int) $step->assigned_to_user_id
            !== (int) $actor->id
        ) {
            return false;
        }

        if (
            !$step->required_role_id
            && !$step->required_permission_id
        ) {
            return false;
        }

        return match ($step->scope_type) {
            'global' => $this->canDecideGlobally(
                $actor,
                $step
            ),

            'organization' => $this->canDecideWithinOrganization(
                $actor,
                $approval,
                $step
            ),

            default => false,
        };
    }

    private function canDecideGlobally(
        User $actor,
        object $step
    ): bool {
        if (
            !$actor->can('approvals.view')
            || !$actor->can('approvals.approve')
        ) {
            return false;
        }

        if ($step->required_role_id) {
            $role = DB::table('roles')
                ->where('id', $step->required_role_id)
                ->where('guard_name', 'web')
                ->first();

            if (
                !$role
                || !$actor->hasRole($role->name, 'web')
            ) {
                return false;
            }
        }

        if ($step->required_permission_id) {
            $permission = DB::table('permissions')
                ->where('id', $step->required_permission_id)
                ->where('guard_name', 'web')
                ->first();

            if (
                !$permission
                || !$actor->can($permission->name)
            ) {
                return false;
            }
        }

        return true;
    }

    private function canDecideWithinOrganization(
        User $actor,
        object $approval,
        object $step
    ): bool {
        if (!$approval->organization_id) {
            return false;
        }

        $organizationId = (int) $approval->organization_id;

        foreach (
            [
                'approvals.view',
                'approvals.approve',
            ] as $permission
        ) {
            if (!$this->organizationRoles->hasPermission(
                $actor,
                $organizationId,
                $permission
            )) {
                return false;
            }
        }

        if ($step->required_role_id) {
            if (!$this->organizationRoles->hasRole(
                $actor,
                $organizationId,
                (int) $step->required_role_id
            )) {
                return false;
            }
        }

        if ($step->required_permission_id) {
            $permission = DB::table('permissions')
                ->where('id', $step->required_permission_id)
                ->where('guard_name', 'web')
                ->first();

            if (!$permission) {
                return false;
            }

            if (!$this->organizationRoles->hasPermission(
                $actor,
                $organizationId,
                $permission->name
            )) {
                return false;
            }
        }

        return true;
    }
}
