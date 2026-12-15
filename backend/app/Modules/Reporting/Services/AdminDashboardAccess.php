<?php

namespace App\Modules\Reporting\Services;

use App\Models\User;

class AdminDashboardAccess
{
    public const SECTIONS = [
        'users',
        'customers',
        'organizations',
        'partners',
        'verification',
        'experts',
        'workforce',
    ];

    public function allows(User $actor, string $section): bool
    {
        if (! in_array($section, self::SECTIONS, true)) {
            return false;
        }

        if (! $actor->can('dashboard.admin')) {
            return false;
        }

        if ($actor->hasRole('super_admin')) {
            return true;
        }

        if (! $actor->hasRole('admin')) {
            return false;
        }

        return match ($section) {
            'users' => $actor->can('users.view'),

            'customers' => $actor->can('customers.view'),

            'organizations' => $actor->can('organizations.view'),

            'partners' => $actor->can('partners.view'),

            'verification' => $actor->can('verifications.view'),

            'experts' => $actor->can('verifications.approve'),

            'workforce' =>
                $actor->can('employees.view') &&
                $actor->can('organizations.view'),

            default => false,
        };
    }

    public function visibleSections(User $actor): array
    {
        return array_values(array_filter(
            self::SECTIONS,
            fn (string $section): bool =>
                $this->allows($actor, $section)
        ));
    }
}