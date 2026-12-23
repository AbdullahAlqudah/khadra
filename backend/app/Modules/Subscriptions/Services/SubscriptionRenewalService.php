<?php

namespace App\Modules\Subscriptions\Services;

use Illuminate\Support\Facades\DB;

final class SubscriptionRenewalService
{
    public function __construct(
        private SubscriptionService $subscriptions,
        private SubscriptionExpiryService $expiry
    ) {}

    public function request(
        int $user,
        string $subscription,
        string $requestKey,
        ?string $planRevision = null
    ): object {
        return DB::transaction(function () use (
            $user,
            $subscription,
            $requestKey,
            $planRevision
        ) {
            $owner = DB::table('users')
                ->where('id', $user)
                ->lockForUpdate()
                ->first(['id']);

            abort_unless($owner, 404);

            $this->expiry->expireForUser($user, now());

            $previous = DB::table('user_subscriptions')
                ->where('user_id', $user)
                ->where('public_id', $subscription)
                ->lockForUpdate()
                ->first();

            abort_unless($previous, 404);

            abort_unless(
                $previous->status === 'expired',
                422,
                'Only expired subscriptions can be renewed.'
            );

            $plan = DB::table('subscription_plans')
                ->where('id', $previous->subscription_plan_id)
                ->first();

            abort_unless($plan, 404);

            $existing = DB::table('user_subscriptions')
                ->where('user_id', $user)
                ->where('request_key', $requestKey)
                ->first();

            if (!$existing) {
                abort_if(
                    DB::table('user_subscriptions')
                        ->where('user_id', $user)
                        ->where('status', 'active')
                        ->exists(),
                    422,
                    'An active subscription already exists.'
                );
            }

            return $this->subscriptions->requestPlan($user, [
                'plan' => $plan->public_id,
                'request_key' => $requestKey,
                'plan_revision' => $planRevision,
            ]);
        }, 3);
    }
}