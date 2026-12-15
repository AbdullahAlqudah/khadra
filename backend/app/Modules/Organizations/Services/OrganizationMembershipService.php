<?php

namespace App\Modules\Organizations\Services;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrganizationMembershipService
{
    public function __construct(
        private readonly OrganizationAccessService $access,
        private readonly SecurityEventService $securityEvents,
        private readonly SessionSecurityService $sessionSecurity
    ) {}

    public function updateRole(
        Request $request,
        User $actor,
        Organization $organization,
        string $memberPublicId,
        string $role
    ): OrganizationMember {
        return DB::transaction(function () use (
            $request,
            $actor,
            $organization,
            $memberPublicId,
            $role
        ) {
            $actor = User::query()
                ->whereKey($actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            $organization = Organization::query()
                ->whereKey($organization->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $this->sessionSecurity->isValid($request, $actor)
                && $this->access->isOwner($actor, $organization),
                403
            );

            if (!in_array($role, [
                'owner',
                'manager',
                'member',
            ], true)) {
                throw ValidationException::withMessages([
                    'membership_role' => 'Invalid membership role.',
                ]);
            }

            $membership = $this->findMember(
                $organization,
                $memberPublicId
            );

            if (
                $membership->membership_role === 'owner'
                && $role !== 'owner'
            ) {
                $this->ensureAnotherOwner(
                    $organization,
                    $membership
                );
            }

            $membership->forceFill([
                'membership_role' => $role,
            ])->save();

            $this->securityEvents->record(
                $request,
                'organization.membership.role_updated',
                'info',
                'success',
                $actor
            );

            return $membership;

        }, 3);
    }

    public function remove(
        Request $request,
        User $actor,
        Organization $organization,
        string $memberPublicId
    ): void {
        DB::transaction(function () use (
            $request,
            $actor,
            $organization,
            $memberPublicId
        ) {
            $actor = User::query()
                ->whereKey($actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            $organization = Organization::query()
                ->whereKey($organization->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $this->sessionSecurity->isValid($request, $actor)
                && $this->access->canManage($actor, $organization),
                403
            );

            $membership = $this->findMember(
                $organization,
                $memberPublicId
            );

            if ($membership->membership_role !== 'member') {
                abort_unless(
                    $this->access->isOwner($actor, $organization),
                    403
                );
            }

            if ($membership->membership_role === 'owner') {
                $this->ensureAnotherOwner(
                    $organization,
                    $membership
                );
            }

            $membership->forceFill([
                'status' => 'left',

                'membership_role' => 'member',

                'left_at' => now(),
            ])->save();

            $this->securityEvents->record(
                $request,
                'organization.membership.removed',
                'info',
                'success',
                $actor
            );

        }, 3);
    }

    private function findMember(
        Organization $organization,
        string $memberPublicId
    ): OrganizationMember {
        return OrganizationMember::query()
            ->where('organization_id', $organization->id)
            ->where('status', 'active')
            ->whereNull('left_at')
            ->whereIn('user_id', User::query()
                ->select('id')
                ->where('public_id', $memberPublicId))
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function ensureAnotherOwner(
        Organization $organization,
        OrganizationMember $membership
    ): void {
        $anotherOwnerExists = OrganizationMember::query()
            ->where('organization_id', $organization->id)
            ->where('membership_role', 'owner')
            ->where('status', 'active')
            ->whereNull('left_at')
            ->where('id', '!=', $membership->id)
            ->whereIn('user_id', User::query()
                ->select('id')
                ->where('status', 'active')
                ->whereNotNull('email_verified_at'))
            ->exists();

        if (!$anotherOwnerExists) {
            throw ValidationException::withMessages([
                'membership_role' =>
                    'The organization must retain at least one active owner.',
            ]);
        }
    }
}