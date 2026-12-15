<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;

final class InventoryOperationalMetrics
{
    public function inspect(): array
    {
        return [
            'out_of_stock_balances' =>
                DB::table('stock_balances')
                    ->where('on_hand_milli', 0)
                    ->count(),

            'fully_reserved_balances' =>
                DB::table('stock_balances')
                    ->where('on_hand_milli', '>', 0)
                    ->whereColumn(
                        'on_hand_milli',
                        'reserved_milli'
                    )->count(),

            'overdue_purchase_orders' =>
                DB::table('purchase_orders')
                    ->whereIn('status', [
                        'ordered',
                        'partially_received',
                    ])
                    ->where(
                        'expected_delivery_at',
                        '<',
                        now()->toDateString()
                    )->count(),

            'posted_goods_receipts' =>
                DB::table('goods_receipts')
                    ->where('status', 'posted')
                    ->count(),
        ];
    }
}