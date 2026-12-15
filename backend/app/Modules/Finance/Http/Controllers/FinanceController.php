<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Services\FinanceReportingService;
use App\Modules\Finance\Services\FinanceReconciliationService;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function __construct(
        private FinanceReportingService $reports,
        private FinanceReconciliationService $reconciliation
    ) {}

    public function overview(Request $request)
    {
        return response()->json([
            'data' => $this->reports->overview($request->all()),
        ]);
    }

    public function trialBalance(Request $request)
    {
        return response()->json([
            'data' => $this->reports->trialBalance($request->all()),
        ]);
    }

    public function payments(Request $request)
    {
        return response()->json([
            'data' => $this->reports->paymentHistory($request->all()),
        ]);
    }

    public function refunds(Request $request)
    {
        return response()->json([
            'data' => $this->reports->refundHistory($request->all()),
        ]);
    }

    public function sellers(Request $request)
    {
        return response()->json([
            'data' => $this->reports->sellerReport($request->all()),
        ]);
    }

    public function reconciliation()
    {
        return response()->json([
            'data' => $this->reconciliation->inspect(),
        ]);
    }
}