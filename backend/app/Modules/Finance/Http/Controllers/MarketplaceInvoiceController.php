<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Services\MarketplaceInvoiceService;
use Illuminate\Http\Request;

class MarketplaceInvoiceController extends Controller
{
    public function __construct(
        private MarketplaceInvoiceService $service
    ) {}

    public function index()
    {
        return response()->json([
            'data' => $this->service->index(),
        ]);
    }

    public function show(string $invoice)
    {
        return response()->json([
            'data' => $this->service->show($invoice),
        ]);
    }

    public function issue(Request $request, string $order)
    {
        $invoice = $this->service->issue(
            $order, (int) $request->user()->id
        );

        return response()->json([
            'data' => $this->service->show($invoice->public_id),
        ]);
    }

    public function credit(Request $request, string $return)
    {
        $credit = $this->service->issueCredit(
            $return, (int) $request->user()->id
        );

        return response()->json([
            'data' => ['public_id' => $credit->public_id],
        ]);
    }

    public function eligibleOrders()
    {
        return response()->json([
            'data' => $this->service->eligibleOrders(),
        ]);
    }

    public function eligibleReturns()
    {
        return response()->json([
            'data' => $this->service->eligibleReturns(),
        ]);
    }

    public function customerIndex(Request $request)
    {
        return response()->json([
            'data' => $this->service->index(
                (int) $request->user()->id
            ),
        ]);
    }

    public function customerShow(Request $request, string $invoice)
    {
        return response()->json([
            'data' => $this->service->show(
                $invoice, (int) $request->user()->id
            ),
        ]);
    }
}