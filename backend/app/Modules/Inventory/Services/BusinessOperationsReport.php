<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Procurement\Services\ReceiptQualityReport;
use App\Modules\Workforce\Services\WorkforceOperationalMonitor;
use Illuminate\Support\Facades\DB;

final class BusinessOperationsReport
{
    public function inspect(): array
    {
        return DB::transaction(function () {
            $quality = app(ReceiptQualityReport::class)->inspect();

            $workforce = app(
                WorkforceOperationalMonitor::class
            )->inspect();

            $orders = DB::table('purchase_orders')
                ->select('status')
                ->selectRaw('COUNT(*) AS record_count')
                ->groupBy('status')
                ->get()
                ->map(fn ($row) => [
                    'status' => $row->status,
                    'count' => (int) $row->record_count,
                ])->values()->all();

            $overdue = DB::table('purchase_orders')
                ->whereIn('status', [
                    'ordered',
                    'partially_received',
                ])
                ->whereNotNull('expected_delivery_at')
                ->where(
                    'expected_delivery_at',
                    '<',
                    now()->toDateString()
                )->count();

            return [
                'healthy' => $quality['healthy']
                    && ($workforce['healthy'] ?? false),

                'procurement' => [
                    'quality' => $quality,
                    'orders_by_status' => $orders,
                    'overdue_orders' => $overdue,
                ],

                'workforce' => [
                    'healthy' => $workforce['healthy'] ?? false,
                    'violation_types' => count(
                        $workforce['violations'] ?? []
                    ),
                ],

                'read_only' => true,
                'checked_at' => now('UTC')->toISOString(),
            ];
        }, 3);
    }
}