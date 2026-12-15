<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StockExceptionService
{
    public function inspect(string $type): array
    {
        $query = match ($type) {
            'out_of_stock' => DB::table('stock_balances')
                ->where('on_hand_milli', 0),

            'fully_reserved_stock' => DB::table('stock_balances')
                ->where('on_hand_milli', '>', 0)
                ->whereColumn(
                    'reserved_milli',
                    '=',
                    'on_hand_milli'
                ),

            'invalid_stock_balances' => DB::table('stock_balances')
                ->where(function ($query) {
                    $query->where('on_hand_milli', '<', 0)
                        ->orWhere('reserved_milli', '<', 0)
                        ->orWhereColumn(
                            'reserved_milli',
                            '>',
                            'on_hand_milli'
                        );
                }),

            default => throw ValidationException::withMessages([
                'type' => 'Unsupported stock exception type.',
            ]),
        };

        $records = $query
            ->orderBy('id')
            ->paginate(25, [
                'id',
                'on_hand_milli',
                'reserved_milli',
            ]);

        return [
            'data' => collect($records->items())
                ->map(fn ($record) => [
                    'id' => $record->id,
                    'on_hand_milli' =>
                        (string) $record->on_hand_milli,
                    'reserved_milli' =>
                        (string) $record->reserved_milli,
                ])->all(),

            'meta' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'total' => $records->total(),
            ],
        ];
    }
}