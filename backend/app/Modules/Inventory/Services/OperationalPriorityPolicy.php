<?php

namespace App\Modules\Inventory\Services;

use InvalidArgumentException;

final class OperationalPriorityPolicy
{
    public function priority(
        int $count,
        string $severity
    ): string {
        if (
            $count < 0
            || !in_array(
                $severity,
                ['critical', 'warning', 'information'],
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid operational finding.'
            );
        }

        return $count === 0 ? 'clear' : $severity;
    }

    public function summarize(array $findings): array
    {
        $summary = [
            'critical' => 0,
            'warning' => 0,
            'information' => 0,
            'clear' => 0,
        ];

        foreach ($findings as $finding) {
            $priority = $this->priority(
                $finding['count'],
                $finding['severity']
            );

            $summary[$priority]++;
        }

        return $summary;
    }
}