<?php

namespace App\Modules\Subscriptions\Services;

use Illuminate\Support\Facades\DB;

final class SubscriptionEntitlementService
{
    public function __construct(
        private SubscriptionFeaturePolicy $features,
        private SubscriptionPeriodPolicy $periods
    ) {}

    public function inspect(int $user): array
    {
        $at = now();

        $records = DB::table('user_subscriptions')
            ->where('user_id', $user)
            ->where('status', 'active')
            ->where('starts_at', '<=', $at)
            ->where('ends_at', '>', $at)
            ->limit(2)
            ->get();

        if ($records->count() !== 1) {
            return [
                'active' => false,
                'conflict' => $records->count() > 1,
                'subscription' => null,
                'features' => [],
            ];
        }

        $record = $records->first();

        if ((string) $record->price_minor !== '0' || !$this->periods->active($record, $at)) {
            return [
                'active' => false,
                'conflict' => false,
                'subscription' => null,
                'features' => [],
            ];
        }

        $features = $this->features->features(
            (string) $record->features_snapshot
        );

        return [
            'active' => true,
            'conflict' => false,
            'subscription' => [
                'public_id' => $record->public_id,
                'billing_interval' => $record->billing_interval,
                'starts_at' => $record->starts_at,
                'ends_at' => $record->ends_at,
            ],
            'features' => $features,
        ];
    }

    public function permits(
        int $user,
        string $code,
        int $used = 0,
        int $requested = 1
    ): bool {
        $report = $this->inspect($user);

        return $report['active']
            && $this->features->permits(
                $report['features'],
                $code,
                $used,
                $requested
            );
    }
}