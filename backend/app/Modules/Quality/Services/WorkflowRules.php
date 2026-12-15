<?php

namespace App\Modules\Quality\Services;

class WorkflowRules
{
    public static function allows(
        string $resource,
        string $from,
        string $to
    ): bool {
        $rules = [
            'inspections' => [
                'scheduled' => ['in_progress', 'cancelled'],
                'in_progress' => ['passed', 'failed'],
            ],
            'corrective-actions' => [
                'open' => ['in_progress'],
                'in_progress' => ['resolved'],
                'resolved' => ['verified', 'in_progress'],
            ],
            'claims' => [
                'submitted' => ['under_review', 'rejected'],
                'under_review' => ['approved', 'rejected'],
                'approved' => ['resolved'],
            ],
            'interactions' => [
                'open' => ['completed', 'cancelled'],
            ],
            'tickets' => [
                'open' => ['in_progress', 'resolved'],
                'in_progress' => ['waiting_customer', 'resolved'],
                'waiting_customer' => ['in_progress', 'resolved'],
                'resolved' => ['closed', 'in_progress'],
            ],
            'feedback' => [
                'pending' => ['approved', 'rejected'],
                'approved' => ['rejected'],
                'rejected' => ['approved'],
            ],
        ];

        return in_array($to, $rules[$resource][$from] ?? [], true);
    }
}