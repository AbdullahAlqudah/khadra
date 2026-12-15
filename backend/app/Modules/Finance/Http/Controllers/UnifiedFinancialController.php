<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Services\UnifiedFinancialOverview;

class UnifiedFinancialController extends Controller
{
    public function __invoke(UnifiedFinancialOverview $service)
    {
        return response()->json([
            'data' => $service->overview(),
        ]);
    }
}