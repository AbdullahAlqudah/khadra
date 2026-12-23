<?php

namespace App\Modules\Subscriptions\Http\Controllers;

use App\Modules\Subscriptions\Services\SubscriptionPlanGovernance;
use Illuminate\Http\Request;

final class SubscriptionPlanGovernanceController
{
    public function revise(Request $request, string $plan, SubscriptionPlanGovernance $service)
    {
        return response()->json(['data' => $service->revise($plan, (int) $request->user()->id, $request->all())]);
    }

    public function history(string $plan, SubscriptionPlanGovernance $service)
    {
        return response()->json(['data' => $service->history($plan)]);
    }

    public function renewalOffer(Request $request, string $subscription, SubscriptionPlanGovernance $service)
    {
        return response()->json(['data' => $service->renewalOffer((int) $request->user()->id, $subscription)]);
    }
}
