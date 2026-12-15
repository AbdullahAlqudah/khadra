<?php

namespace App\Modules\Partners\Services;

use App\Models\User;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerActivity;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrganizationAccessService;

class PartnerAccessService
{
    public function __construct(
        private readonly OrganizationAccessService $organizations
    ) {}

    public function canAccess(
        User $user,
        Partner $partner
    ): bool {
        if (
            !$user->isActive()
            || !$user->email_verified_at
            || !in_array(
                $partner->status,
                ['pending', 'active'],
                true
            )
        ) {
            return false;
        }

        if ($partner->partner_type === 'individual') {
            return (int) $partner->user_id === (int) $user->id;
        }

        if ($partner->partner_type === 'organization') {
            $organization = Organization::query()
                ->find($partner->organization_id);

            return $organization !== null
                && $this->organizations->canAccess(
                    $user,
                    $organization
                );
        }

        return false;
    }

    public function canManage(
        User $user,
        Partner $partner
    ): bool {
        if (!$this->canAccess($user, $partner)) {
            return false;
        }

        if ($partner->partner_type === 'individual') {
            return true;
        }

        $organization = Organization::query()
            ->find($partner->organization_id);

        return $organization !== null
            && $this->organizations->canManage(
                $user,
                $organization
            );
    }

    public function canManageActivity(
        User $user,
        Partner $partner,
        PartnerActivity $activity
    ): bool {
        return (int) $activity->partner_id === (int) $partner->id
            && $this->canManage($user, $partner);
    }

    public function canOperateActivity(
        User $user,
        Partner $partner,
        PartnerActivity $activity
    ): bool {
        if (
            !$this->canManageActivity(
                $user,
                $partner,
                $activity
            )
            || $partner->status !== 'active'
            || $partner->verification_status !== 'verified'
            || $activity->status !== 'active'
            || $activity->approval_status !== 'approved'
            || $activity->verification_status !== 'verified'
            || $activity->suspended_at !== null
        ) {
            return false;
        }

        if (
            $activity->license_expires_at !== null
            && now()->greaterThanOrEqualTo(
                $activity->license_expires_at
            )
        ) {
            return false;
        }

        if ($partner->partner_type === 'organization') {
            $organization = Organization::query()
                ->find($partner->organization_id);

            return $organization !== null
                && $this->organizations->canOperate(
                    $user,
                    $organization
                );
        }

        return true;
    }
}