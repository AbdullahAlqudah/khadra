<?php

namespace App\Modules\Services\Services;

use App\Modules\Organizations\Models\OrganizationMember;
use Illuminate\Validation\ValidationException;

class ExpertProviderMembership
{
    public function ensureActiveMembership(
        int $organizationId,
        int $expertUserId
    ): OrganizationMember {
        $membership = OrganizationMember::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', $expertUserId)
            ->where('status', 'active')
            ->whereNotNull('joined_at')
            ->whereNull('left_at')
            ->lockForUpdate()
            ->first();

        if (!$membership || !$membership->isActive()) {
            throw ValidationException::withMessages([
                'expert' =>
                    'The expert must have an active membership in the service organization.',
            ]);
        }

        return $membership;
    }
}