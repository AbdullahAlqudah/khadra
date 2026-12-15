<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Services\PartnerCommissionService;
use Illuminate\Http\Request;

class PartnerCommissionController extends Controller
{
    public function __construct(
        private PartnerCommissionService $service
    ) {}

    public function index(Request $request)
    {
        return response()->json([
            'data' => $this->service->index($request->all()),
        ]);
    }

    public function update(Request $request, string $partner)
    {
        return response()->json([
            'data' => $this->service->change(
                $partner,
                (int) $request->user()->id,
                $request->all()
            ),
        ]);
    }

    public function history(string $partner)
    {
        return response()->json([
            'data' => $this->service->history($partner),
        ]);
    }
}