<?php

namespace App\Modules\Commerce\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class TransferReviewHistoryController
{
    public function __invoke(
        Request $request,
        string $transfer
    ): JsonResponse {
        $request->validate([
            'page' => 'sometimes|integer|min:1|max:10000',
        ]);

        $record = DB::table('payment_transfer_records')
            ->where('public_id', $transfer)
            ->first();

        abort_unless($record, 404);

        $history = DB::table('payment_transfer_reviews')
            ->where('transfer_id', $record->id)
            ->orderByDesc('id')
            ->paginate(25, [
                'id',
                'actor_id',
                'previous_status',
                'next_status',
                'notes',
                'created_at',
            ]);

        return response()->json([
            'data' => $history->items(),
            'meta' => [
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'total' => $history->total(),
            ],
            'historical_reviews_may_be_incomplete' => true,
        ])->header('Cache-Control', 'private, no-store');
    }
}