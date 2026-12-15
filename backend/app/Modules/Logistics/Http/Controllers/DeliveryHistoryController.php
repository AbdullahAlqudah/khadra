<?php

namespace App\Modules\Logistics\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

final class DeliveryHistoryController
{
    public function __invoke(string $delivery): JsonResponse
    {
        $record = DB::table('logistics_deliveries')
            ->where('public_id', $delivery)
            ->first();

        abort_unless($record, 404);

        $events = DB::table('delivery_events')
            ->where('logistics_delivery_id', $record->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(25, [
                'id',
                'status',
                'notes',
                'occurred_at',
            ]);

        return response()->json([
            'data' => $events->items(),
            'meta' => [
                'current_page' => $events->currentPage(),
                'last_page' => $events->lastPage(),
                'total' => $events->total(),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }
}