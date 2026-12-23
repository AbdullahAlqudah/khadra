<?php

namespace App\Modules\Commerce\Http\Controllers;

use App\Modules\Commerce\Services\MarketplaceDeliveryMonitor;
use Illuminate\Http\JsonResponse;

final class MarketplaceDeliveryMonitorController
{
    public function __invoke(MarketplaceDeliveryMonitor $monitor): JsonResponse
    {
        return response()->json(['data' => $monitor->inspect()])
            ->header('Cache-Control', 'private, no-store');
    }
}
