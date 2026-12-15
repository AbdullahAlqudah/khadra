<?php

namespace App\Modules\Identity\Services;

final class AccountActivationPolicy
{
    public static function allows(
        array $roles,
        bool $hasActiveIndividualCustomer,
        bool $isBusinessAccount
    ): bool {
        if (array_intersect(
            $roles,
            ['admin', 'super_admin', 'employee']
        ) !== []) {
            return false;
        }

        $roles = array_values(array_unique($roles));

        if ($roles === ['customer']) {
            return $hasActiveIndividualCustomer;
        }

        if ($roles === ['partner']) {
            return $isBusinessAccount
                && !$hasActiveIndividualCustomer;
        }

        return false;
    }
}