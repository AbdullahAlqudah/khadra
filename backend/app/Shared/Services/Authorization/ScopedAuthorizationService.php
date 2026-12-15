<?php

namespace App\Shared\Services\Authorization;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ScopedAuthorizationService
{
    public function membership(
        User $actor,
        int $organizationId
    ): ?object {
        if (
            !$actor->isActive()
            || $actor->email_verified_at === null
        ) {
            return null;
        }

        return DB::table('organization_members as members')
            ->join(
                'organizations',
                'organizations.id',
                '=',
                'members.organization_id'
            )
            ->where('members.user_id', $actor->id)
            ->where('members.organization_id', $organizationId)
            ->where('members.status', 'active')
            ->whereNull('members.left_at')
            ->whereNull('organizations.deleted_at')
            ->whereIn(
                'organizations.status',
                ['pending', 'active']
            )
            ->select([
                'members.id',
                'members.organization_id',
                'members.membership_role',
                'organizations.status as organization_status',
                'organizations.verification_status',
            ])
            ->first();
    }

    public function canAccess(
        User $actor,
        int $organizationId
    ): bool {
        return $this->membership(
            $actor,
            $organizationId
        ) !== null;
    }

    public function canManage(
        User $actor,
        int $organizationId
    ): bool {
        $membership = $this->membership(
            $actor,
            $organizationId
        );

        return $membership !== null
            && in_array(
                $membership->membership_role,
                ['owner', 'manager'],
                true
            );
    }

    public function isOwner(
        User $actor,
        int $organizationId
    ): bool {
        return $this->membership(
            $actor,
            $organizationId
        )?->membership_role === 'owner';
    }

    public function canOperate(
        User $actor,
        int $organizationId
    ): bool {
        $membership = $this->membership(
            $actor,
            $organizationId
        );

        return $membership !== null
            && $membership->organization_status === 'active'
            && $membership->verification_status === 'verified';
    }

    public function canPerform(
        User $actor,
        int $organizationId,
        string $permission
    ): bool {
        if (!$this->canOperate($actor, $organizationId)) {
            return false;
        }

        return app(OrganizationRoleService::class)
            ->hasPermission(
                $actor,
                $organizationId,
                $permission
            );
    }

    public function authorize(
        User $actor,
        int $organizationId,
        string $permission
    ): void {
        abort_unless(
            $this->canPerform(
                $actor,
                $organizationId,
                $permission
            ),
            403,
            'Organization permission denied.'
        );
    }
}
