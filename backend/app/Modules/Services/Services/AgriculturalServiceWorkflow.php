<?php

namespace App\Modules\Services\Services;

class AgriculturalServiceWorkflow
{
    public const TRANSITIONS = [
        'schedule' => [
            'from' => 'accepted',
            'to' => 'scheduled',
        ],
        'start' => [
            'from' => 'scheduled',
            'to' => 'in_progress',
        ],
        'complete' => [
            'from' => 'in_progress',
            'to' => 'completed',
        ],
    ];

    public function canQuote(string $status): bool
    {
        return in_array(
            $status,
            ['requested', 'quoted'],
            true
        );
    }

    public function canCancel(string $status): bool
    {
        return in_array(
            $status,
            ['requested', 'quoted'],
            true
        );
    }

    public function canAccept(
        string $requestStatus,
        string $quoteStatus
    ): bool {
        return $requestStatus === 'quoted'
            && $quoteStatus === 'offered';
    }

    public function canTransition(
        string $status,
        string $action
    ): bool {
        return isset(self::TRANSITIONS[$action])
            && self::TRANSITIONS[$action]['from'] === $status;
    }

    public function nextStatus(
        string $status,
        string $action
    ): ?string {
        if (!$this->canTransition($status, $action)) {
            return null;
        }

        return self::TRANSITIONS[$action]['to'];
    }

    public function isTerminal(string $status): bool
    {
        return in_array(
            $status,
            ['completed', 'cancelled'],
            true
        );
    }

    public function canStartOn(
        ?string $scheduledDate,
        string $today
    ): bool {
        return $scheduledDate !== null
            && $scheduledDate <= $today;
    }
}