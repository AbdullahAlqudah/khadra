<?php

namespace App\Modules\Commerce\Http\Controllers;

use App\Modules\Commerce\Payments\TransferFinancialMonitor;
use App\Modules\Commerce\Payments\TransferPresenter;
use App\Modules\Commerce\Payments\TransferReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AdminTransferController
{
    public function index(
        Request $request,
        TransferPresenter $presenter
    ): JsonResponse {
        $data = $request->validate([
            'status' => [
                'sometimes',
                'in:submitted,under_review,statement_matched,rejected,reconciled',
            ],
            'provider' => [
                'sometimes',
                'in:cliq,orange_money,bank_transfer',
            ],
            'page' => 'sometimes|integer|min:1|max:10000',
        ]);

        $query = DB::table('payment_transfer_records');

        if (isset($data['status'])) {
            $query->where('status', $data['status']);
        }

        if (isset($data['provider'])) {
            $query->where('provider', $data['provider']);
        }

        $records = $query->orderByDesc('id')->paginate(25);

        return response()->json([
            'data' => $records->getCollection()
                ->map(fn ($record) =>
                    $presenter->present($record, true)
                )->values(),

            'meta' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'total' => $records->total(),
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function review(
        Request $request,
        string $transfer,
        TransferReviewService $service,
        TransferPresenter $presenter
    ): JsonResponse {
        $record = $service->review(
            (int) $request->user()->id,
            $transfer,
            $request->all()
        );

        return response()->json([
            'data' => $presenter->present($record, true),
        ])->header('Cache-Control', 'no-store');
    }

    public function overview(
        TransferFinancialMonitor $monitor
    ): JsonResponse {
        return response()->json([
            'data' => $monitor->inspect(),
        ])->header('Cache-Control', 'no-store');
    }
}