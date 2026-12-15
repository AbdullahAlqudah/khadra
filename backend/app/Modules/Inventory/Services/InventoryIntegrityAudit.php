<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;

final class InventoryIntegrityAudit
{
    public function inspect(): array
    {
        return DB::transaction(function (): array {
            $violations = [];

            $this->add(
                $violations,
                'invalid_stock_balance',
                DB::table('stock_balances')
                    ->where(function ($query) {
                        $query
                            ->where('reserved_milli', '<', 0)
                            ->orWhereColumn(
                                'on_hand_milli',
                                '<',
                                'reserved_milli'
                            )
                            ->orWhere(
                                'on_hand_milli',
                                '>',
                                InventoryIntegrityRules::MAX_QUANTITY
                            );
                    })->count()
            );

            $movements = DB::table('stock_movements')
                ->select('stock_balance_id')
                ->selectRaw(
                    'SUM(on_hand_delta_milli) AS on_hand_total'
                )
                ->selectRaw(
                    'SUM(reserved_delta_milli) AS reserved_total'
                )
                ->groupBy('stock_balance_id');

            $this->add(
                $violations,
                'stock_movement_mismatch',
                DB::table('stock_balances as b')
                    ->leftJoinSub(
                        $movements,
                        'm',
                        'm.stock_balance_id',
                        '=',
                        'b.id'
                    )
                    ->where(function ($query) {
                        $query
                            ->whereRaw(
                                'b.on_hand_milli <> COALESCE(m.on_hand_total, 0)'
                            )
                            ->orWhereRaw(
                                'b.reserved_milli <> COALESCE(m.reserved_total, 0)'
                            );
                    })->count()
            );

            $held = DB::table('stock_reservations')
                ->where('status', 'held')
                ->select('stock_balance_id')
                ->selectRaw('SUM(quantity_milli) AS held_total')
                ->groupBy('stock_balance_id');

            $this->add(
                $violations,
                'reservation_balance_mismatch',
                DB::table('stock_balances as b')
                    ->leftJoinSub(
                        $held,
                        'r',
                        'r.stock_balance_id',
                        '=',
                        'b.id'
                    )
                    ->whereRaw(
                        'b.reserved_milli <> COALESCE(r.held_total, 0)'
                    )->count()
            );

            $this->add(
                $violations,
                'invalid_reservation_quantity',
                DB::table('stock_reservations')
                    ->where('quantity_milli', '<=', 0)
                    ->count()
            );

            $this->add(
                $violations,
                'invalid_reservation_status',
                DB::table('stock_reservations')
                    ->whereNotIn('status', [
                        'held',
                        'consumed',
                        'released',
                        'expired',
                    ])->count()
            );

            $this->add(
                $violations,
                'reservation_movement_scope_mismatch',
                DB::table('stock_movements as m')
                    ->join(
                        'stock_reservations as r',
                        'r.id',
                        '=',
                        'm.stock_reservation_id'
                    )
                    ->whereColumn(
                        'm.stock_balance_id',
                        '!=',
                        'r.stock_balance_id'
                    )->count()
            );

            $this->add(
                $violations,
                'warehouse_organization_mismatch',
                DB::table('stock_balances as b')
                    ->join(
                        'warehouses as w',
                        'w.id',
                        '=',
                        'b.warehouse_id'
                    )
                    ->whereColumn(
                        'b.organization_id',
                        '!=',
                        'w.organization_id'
                    )->count()
            );

            $this->add(
                $violations,
                'inventory_item_organization_mismatch',
                DB::table('stock_balances as b')
                    ->join(
                        'inventory_items as i',
                        'i.id',
                        '=',
                        'b.inventory_item_id'
                    )
                    ->whereColumn(
                        'b.organization_id',
                        '!=',
                        'i.organization_id'
                    )->count()
            );

            $this->add(
                $violations,
                'invalid_purchase_order_quantity',
                DB::table('purchase_order_lines')
                    ->where(function ($query) {
                        $query
                            ->where('quantity_milli', '<=', 0)
                            ->orWhere('received_milli', '<', 0)
                            ->orWhereColumn(
                                'received_milli',
                                '>',
                                'quantity_milli'
                            );
                    })->count()
            );

            $this->add(
                $violations,
                'completed_order_has_unreceived_lines',
                DB::table('purchase_orders as o')
                    ->where('o.status', 'received')
                    ->whereExists(function ($query) {
                        $query->selectRaw('1')
                            ->from('purchase_order_lines as l')
                            ->whereColumn(
                                'l.purchase_order_id',
                                'o.id'
                            )
                            ->whereColumn(
                                'l.received_milli',
                                '<',
                                'l.quantity_milli'
                            );
                    })->count()
            );

            $expiredHeld = DB::table('stock_reservations')
                ->where('status', 'held')
                ->where('expires_at', '<=', now()->utc())
                ->count();

            $procurement = app(
                \App\Modules\Procurement\Services\ProcurementIntegrityAudit::class
            )->inspect();

            $batches = app(BatchIntegrityAudit::class)->inspect();

            $violations = array_merge(
                $violations,
                $procurement,
                $batches['violations']
            );

            $metrics = app(
                InventoryOperationalMetrics::class
            )->inspect();

            return [
                'healthy' => $violations === [],
                'counts' => [
                    'warehouses' => DB::table('warehouses')->count(),
                    'inventory_items' => DB::table('inventory_items')->count(),
                    'stock_balances' => DB::table('stock_balances')->count(),
                    'stock_movements' => DB::table('stock_movements')->count(),
                    'held_reservations' => DB::table('stock_reservations')
                        ->where('status', 'held')->count(),
                    'purchase_orders' => DB::table('purchase_orders')->count(),
                    ...$metrics,
                ],
                'warnings' => [
                    'expired_held_reservations' => $expiredHeld,
                    ...$batches['warnings'],
                ],
                'violations' => $violations,
                'checked_at' => now()->utc()->toISOString(),
            ];
        }, 3);
    }

    private function add(
        array &$violations,
        string $type,
        int $count
    ): void {
        if ($count > 0) {
            $violations[] = [
                'type' => $type,
                'count' => $count,
            ];
        }
    }
}