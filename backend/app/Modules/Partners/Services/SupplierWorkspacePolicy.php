<?php

namespace App\Modules\Partners\Services;

class SupplierWorkspacePolicy
{
    public static function allows(array $workspace): bool
    {
        if (
            ($workspace['type'] ?? null) !== 'partner'
            || ($workspace['operational'] ?? false) !== true
        ) {
            return false;
        }

        $ownerType = $workspace['owner_type'] ?? null;

        $canManage = $ownerType === 'individual'
            || (
                $ownerType === 'organization'
                && in_array(
                    $workspace['membership_role'] ?? null,
                    ['owner', 'manager'],
                    true
                )
            );

        if (!$canManage) {
            return false;
        }

        foreach ($workspace['activities'] ?? [] as $activity) {
            if (
                ($activity['code'] ?? null) === 'supplier'
                && ($activity['operational'] ?? false) === true
                && !empty($activity['public_id'])
            ) {
                return true;
            }
        }

        return false;
    }
}