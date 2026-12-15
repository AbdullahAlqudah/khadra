<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;

final class BatchExpiryService
{
    public function inspect(string $type): array
    {
        $today = now('UTC')->toDateString();

        $query = DB::table('stock_batches')
            ->where('quantity_milli', '>', 0)
            ->whereNotNull('expires_at');

        if ($type === 'expired') {
            $query->where('expires_at', '<', $today);
        } else {
            $query->whereBetween('expires_at', [
                $today,
                now('UTC')->addDays(30)->toDateString(),
            ]);
        }

        $records = $query
            ->orderBy('expires_at')
            ->orderBy('id')
            ->paginate(25, [
                'id',
                'quantity_milli',
                'expires_at',
                'status',
            ]);

        return [
            'data' => collect($records->items())
                ->map(fn ($record) => [
                    'id' => $record->id,
                    'quantity_milli' =>
                        (string) $record->quantity_milli,
                    'expires_at' => $record->expires_at,
                    'status' => $record->status,
                ])->all(),

            'meta' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'total' => $records->total(),
            ],
        ];
    }
}