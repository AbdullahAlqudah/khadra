<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;

final class BatchAllocationIntegrityAudit
{
    public function inspect(): array
    {
        return DB::transaction(function (): array {
            $violations = [];

            $scopeMismatch = DB::table(
                'stock_batch_allocations as a'
            )
                ->join(
                    'stock_batches as b',
                    'b.id',
                    '=',
                    'a.stock_batch_id'
                )
                ->join(
                    'stock_reservations as r',
                    'r.id',
                    '=',
                    'a.stock_reservation_id'
                )
                ->whereColumn(
                    'b.stock_balance_id',
                    '!=',
                    'r.stock_balance_id'
                )
                ->count();

            $invalidQuantity = DB::table(
                'stock_batch_allocations'
            )
                ->where(function ($query) {
                    $query
                        ->where('quantity_milli', '<=', 0)
                        ->orWhere(
                            'quantity_milli',
                            '>',
                            1_000_000_000_000
                        );
                })
                ->count();

            $statusMismatch = DB::table(
                'stock_batch_allocations as a'
            )
                ->join(
                    'stock_reservations as r',
                    'r.id',
                    '=',
                    'a.stock_reservation_id'
                )
                ->whereColumn(
                    'a.status',
                    '!=',
                    'r.status'
                )
                ->count();

            $invalidResolution = DB::table(
                'stock_batch_allocations'
            )
                ->where(function ($query) {
                    $query
                        ->where(function ($q) {
                            $q->where('status', 'held')
                                ->whereNotNull('resolved_at');
                        })
                        ->orWhere(function ($q) {
                            $q->where('status', '!=', 'held')
                                ->whereNull('resolved_at');
                        });
                })
                ->count();

            $heldTotals = DB::table(
                'stock_batch_allocations'
            )
                ->where('status', 'held')
                ->select('stock_batch_id')
                ->selectRaw(
                    'SUM(quantity_milli) AS held_total'
                )
                ->groupBy('stock_batch_id');

            $overallocated = DB::table(
                'stock_batches as b'
            )
                ->joinSub(
                    $heldTotals,
                    't',
                    't.stock_batch_id',
                    '=',
                    'b.id'
                )
                ->whereColumn(
                    't.held_total',
                    '>',
                    'b.quantity_milli'
                )
                ->count();

            $reservationTotals = DB::table(
                'stock_batch_allocations'
            )
                ->select('stock_reservation_id')
                ->selectRaw(
                    'SUM(quantity_milli) AS allocated_total'
                )
                ->groupBy('stock_reservation_id');

            $reservationMismatch = DB::table(
                'stock_reservations as r'
            )
                ->joinSub(
                    $reservationTotals,
                    't',
                    't.stock_reservation_id',
                    '=',
                    'r.id'
                )
                ->whereColumn(
                    't.allocated_total',
                    '!=',
                    'r.quantity_milli'
                )
                ->count();

            foreach ([
                'allocation_scope_mismatch' => $scopeMismatch,
                'invalid_allocation_quantity' => $invalidQuantity,
                'allocation_status_mismatch' => $statusMismatch,
                'invalid_allocation_resolution' => $invalidResolution,
                'batch_overallocated' => $overallocated,
                'reservation_allocation_mismatch' =>
                    $reservationMismatch,
            ] as $type => $count) {
                if ($count > 0) {
                    $violations[] = [
                        'type' => $type,
                        'count' => $count,
                    ];
                }
            }

            $unallocated = DB::table(
                'stock_reservations as r'
            )
                ->where('r.status', 'held')
                ->whereExists(function ($query) {
                    $query->selectRaw('1')
                        ->from('stock_batches as b')
                        ->whereColumn(
                            'b.stock_balance_id',
                            'r.stock_balance_id'
                        );
                })
                ->whereNotExists(function ($query) {
                    $query->selectRaw('1')
                        ->from('stock_batch_allocations as a')
                        ->whereColumn(
                            'a.stock_reservation_id',
                            'r.id'
                        );
                })
                ->count();

            return [
                'healthy' => $violations === [],
                'violations' => $violations,
                'warnings' => [
                    'unallocated_tracked_reservations' =>
                        $unallocated,
                ],
                'counts' => [
                    'allocations' =>
                        DB::table(
                            'stock_batch_allocations'
                        )->count(),

                    'held_allocations' =>
                        DB::table(
                            'stock_batch_allocations'
                        )->where('status', 'held')->count(),
                ],
                'checked_at' => now('UTC')->toISOString(),
            ];
        }, 3);
    }
}