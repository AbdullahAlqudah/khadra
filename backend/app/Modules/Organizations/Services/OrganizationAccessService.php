<?php

namespace App\Modules\Organizations\Services;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Enums\MembershipRole;

class OrganizationAccessService
{
    public function membership(
        User $user,
        Organization $organization
    ): ?OrganizationMember {
        if (
            !$user->isActive() ||
            $organization->trashed() ||
            !in_array($organization->status, [
                'active',
                'pending',
            ], true)
        ) {
            return null;
        }

        return OrganizationMember::query()
            ->where('organization_id', $organization->getKey())
            ->where('user_id', $user->getKey())
            ->where('status', 'active')
            ->whereNull('left_at')
            ->first();
    }

    public function canAccess(
        User $user,
        Organization $organization
    ): bool {
        return $this->membership(
            $user,
            $organization
        ) !== null;
    }

    public function canManage(
        User $user,
        Organization $organization
    ): bool {
        $membership = $this->membership(
            $user,
            $organization
        );

        return $membership !== null &&
            in_array(
                $membership->membership_role,
                [
                    MembershipRole::OWNER->value,
                    MembershipRole::MANAGER->value,
                ],
                true
            );
    }

    public function isOwner(
        User $user,
        Organization $organization
    ): bool {
        return $this->membership(
            $user,
            $organization
        )?->membership_role === MembershipRole::OWNER->value;
    }

    public function canOperate(
        User $user,
        Organization $organization
    ): bool {
        return $organization->status === 'active' &&
            $organization->verification_status === 'verified' &&
            $this->canAccess($user, $organization);
    }
}