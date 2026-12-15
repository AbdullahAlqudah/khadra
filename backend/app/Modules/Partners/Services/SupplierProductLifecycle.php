<?php

namespace App\Modules\Partners\Services;

final class SupplierProductLifecycle
{
    public static function canTransition(
        string $current,
        string $target
    ): bool {
        return match ($current) {
            'draft' => in_array(
                $target,
                ['draft', 'active', 'archived'],
                true
            ),
            'active' => in_array(
                $target,
                ['active', 'draft', 'archived'],
                true
            ),
            'archived' => $target === 'archived',
            default => false,
        };
    }

    public static function canEdit(string $status): bool
    {
        return in_array($status, ['draft', 'active'], true);
    }
}