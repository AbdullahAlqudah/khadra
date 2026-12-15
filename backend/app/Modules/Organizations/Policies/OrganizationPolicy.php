<?php

namespace App\Modules\Organizations\Policies;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrganizationAccessService;

class OrganizationPolicy
{
    public function __construct(
        private readonly OrganizationAccessService $access
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function view(
        User $user,
        Organization $organization
    ): bool {
        return $this->access->canAccess(
            $user,
            $organization
        );
    }

    public function create(User $user): bool
    {
        return $user->isActive() &&
            $user->email_verified_at !== null;
    }

    public function update(
        User $user,
        Organization $organization
    ): bool {
        return $this->access->canManage(
            $user,
            $organization
        );
    }

    public function inviteMembers(
        User $user,
        Organization $organization
    ): bool {
        return $this->access->canManage(
            $user,
            $organization
        );
    }

    public function manageRoles(
        User $user,
        Organization $organization
    ): bool {
        return $this->access->isOwner(
            $user,
            $organization
        );
    }

    public function delete(
        User $user,
        Organization $organization
    ): bool {
        return false;
    }
}