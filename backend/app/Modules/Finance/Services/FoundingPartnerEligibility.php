<?php

namespace App\Modules\Finance\Services;

final class FoundingPartnerEligibility
{
    public const BENEFIT_DAYS = 90;

    public function allows(
        object $partner,
        bool $hasEligibleActivity,
        bool $previouslyActivated
    ): bool {
        return ($partner->status ?? null) === 'active'
            && ($partner->verification_status ?? null) === 'verified'
            && $hasEligibleActivity
            && ! $previouslyActivated;
    }
}