<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;

final class ErpActionCenterService
{
    public function __construct(
        private readonly OperationalPriorityPolicy $policy
    ) {
    }

    public function inspect(bool $includeProcurement = false): array
    {
        return DB::transaction(function () use ($includeProcurement): array {
            $today = now('UTC')->toDateString();

            $inventory = app(
                InventoryIntegrityAudit::class
            )->inspect();

            $operations = app(
                ErpOperationsService::class
            )->inspect();

            $readiness = app(
                ErpReadinessService::class
            )->inspect();

            $findings = [
                [
                    'code' => 'inventory_integrity',
                    'module' => 'inventory',
                    'count' => $inventory['healthy'] ? 0 : 1,
                    'severity' => 'critical',
                    'unit' => 'checks',
                ],
                [
                    'code' => 'stock_tracking_integrity',
                    'module' => 'inventory',
                    'count' => $operations['tracking']['healthy']
                        ? 0 : 1,
                    'severity' => 'critical',
                    'unit' => 'checks',
                ],
                [
                    'code' => 'workforce_integrity',
                    'module' => 'workforce',
                    'count' => $operations['workforce']['healthy']
                        ? 0 : 1,
                    'severity' => 'critical',
                    'unit' => 'checks',
                ],
                [
                    'code' => 'invalid_stock_balances',
                    'module' => 'inventory',
                    'count' => DB::table('stock_balances')
                        ->where(function ($query) {
                            $query
                                ->where('on_hand_milli', '<', 0)
                                ->orWhere('reserved_milli', '<', 0)
                                ->orWhereColumn(
                                    'reserved_milli',
                                    '>',
                                    'on_hand_milli'
                                );
                        })->count(),
                    'severity' => 'critical',
                    'unit' => 'records',
                ],
                [
                    'code' => 'expired_positive_batches',
                    'module' => 'inventory',
                    'count' => DB::table('stock_batches')
                        ->where('quantity_milli', '>', 0)
                        ->whereNotNull('expires_at')
                        ->where('expires_at', '<', $today)
                        ->count(),
                    'severity' => 'warning',
                    'unit' => 'records',
                ],
                [
                    'code' => 'expiring_positive_batches',
                    'module' => 'inventory',
                    'count' => DB::table('stock_batches')
                        ->where('quantity_milli', '>', 0)
                        ->whereBetween('expires_at', [
                            $today,
                            now('UTC')->addDays(30)->toDateString(),
                        ])
                        ->count(),
                    'severity' => 'warning',
                    'unit' => 'records',
                ],
                [
                    'code' => 'out_of_stock',
                    'module' => 'inventory',
                    'count' => DB::table('stock_balances')
                        ->where('on_hand_milli', 0)
                        ->count(),
                    'severity' => 'warning',
                    'unit' => 'records',
                ],
                [
                    'code' => 'fully_reserved_stock',
                    'module' => 'inventory',
                    'count' => DB::table('stock_balances')
                        ->where('on_hand_milli', '>', 0)
                        ->whereColumn(
                            'reserved_milli',
                            '=',
                            'on_hand_milli'
                        )
                        ->count(),
                    'severity' => 'information',
                    'unit' => 'records',
                ],
                [
                    'code' => 'posted_goods_receipts',
                    'module' => 'procurement',
                    'count' => DB::table('goods_receipts')
                        ->where('status', 'posted')
                        ->count(),
                    'severity' => 'information',
                    'unit' => 'records',
                ],
            ];

            if ($includeProcurement) {
                $procurement = app(
                    \App\Modules\Procurement\Services\ProcurementOperationsService::class
                )->overview(null, false);

                foreach ($procurement['counts'] as $code => $count) {
                    $findings[] = [
                        'code' => 'procurement_'.$code,
                        'module' => 'procurement',
                        'count' => $count,
                        'severity' => $code === 'draft_orders'
                            ? 'information'
                            : 'warning',
                        'unit' => 'records',
                    ];
                }
            }

            foreach ($findings as &$finding) {
                $finding['priority'] = $this->policy->priority(
                    $finding['count'],
                    $finding['severity']
                );
            }

            unset($finding);

            $summary = $this->policy->summarize($findings);

            $rank = [
                'critical' => 0,
                'warning' => 1,
                'information' => 2,
                'clear' => 3,
            ];

            usort(
                $findings,
                fn ($left, $right) =>
                    $rank[$left['priority']]
                    <=> $rank[$right['priority']]
            );

            return [
                'healthy' => $summary['critical'] === 0
                    && $readiness['healthy'],

                'summary' => $summary,
                'findings' => $findings,

                'modules' => [
                    'inventory' => [
                        'healthy' => $inventory['healthy'],
                        'tracking_healthy' =>
                            $operations['tracking']['healthy'],
                    ],
                    'procurement' => [
                        'quality' => $operations['procurement'],
                    ],
                    'workforce' => [
                        'healthy' =>
                            $operations['workforce']['healthy'],
                    ],
                ],

                'erp_readiness' => $readiness['status'],
                'read_only' => true,
                'checked_at' => now('UTC')->toISOString(),
            ];
        }, 3);
    }
}