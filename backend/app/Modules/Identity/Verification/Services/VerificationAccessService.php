<?php

namespace App\Modules\Identity\Verification\Services;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrganizationAccessService;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerActivity;
use App\Modules\Partners\Services\PartnerAccessService;
use App\Modules\Identity\Verification\Enums\VerificationTargetType;
use Illuminate\Database\Eloquent\Model;

class VerificationAccessService
{
    public function __construct(
        private readonly OrganizationAccessService $organizations,
        private readonly PartnerAccessService $partners
    ) {}

    public function resolveTarget(
        VerificationTargetType $type,
        string $publicId
    ): Model {
        $model = match ($type) {
            VerificationTargetType::USER => User::class,

            VerificationTargetType::ORGANIZATION =>
                Organization::class,

            VerificationTargetType::PARTNER =>
                Partner::class,

            VerificationTargetType::PARTNER_ACTIVITY =>
                PartnerActivity::class,
        };

        return $model::query()
            ->where('public_id', $publicId)
            ->firstOrFail();
    }

    public function canManageTarget(
        User $user,
        VerificationTargetType $type,
        Model $target
    ): bool {
        if (
            !$user->isActive()
            || !$user->email_verified_at
        ) {
            return false;
        }

        return match ($type) {
            VerificationTargetType::USER =>
                $target instanceof User
                && (int) $target->id === (int) $user->id,

            VerificationTargetType::ORGANIZATION =>
                $target instanceof Organization
                && $this->organizations->canManage(
                    $user,
                    $target
                ),

            VerificationTargetType::PARTNER =>
                $target instanceof Partner
                && $this->partners->canManage(
                    $user,
                    $target
                ),

            VerificationTargetType::PARTNER_ACTIVITY =>
                $target instanceof PartnerActivity
                && $this->canManageActivity(
                    $user,
                    $target
                ),
        };
    }

    public function canManageRequest(
        User $user,
        object $verification
    ): bool {
        foreach (VerificationTargetType::cases() as $type) {
            $foreignKey = $type->foreignKey();

            if ($verification->{$foreignKey} === null) {
                continue;
            }

            $model = match ($type) {
                VerificationTargetType::USER =>
                    User::class,

                VerificationTargetType::ORGANIZATION =>
                    Organization::class,

                VerificationTargetType::PARTNER =>
                    Partner::class,

                VerificationTargetType::PARTNER_ACTIVITY =>
                    PartnerActivity::class,
            };

            $target = $model::query()
                ->find($verification->{$foreignKey});

            return $target !== null
                && $this->canManageTarget(
                    $user,
                    $type,
                    $target
                );
        }

        return false;
    }

    private function canManageActivity(
        User $user,
        PartnerActivity $activity
    ): bool {
        $partner = Partner::query()
            ->find($activity->partner_id);

        return $partner !== null
            && $this->partners->canManageActivity(
                $user,
                $partner,
                $activity
            );
    }
}