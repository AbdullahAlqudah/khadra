<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class ProcurementOperationsService
{
    public const TYPES = [
        'submitted_requests',
        'approved_requests',
        'draft_orders',
        'overdue_orders',
        'declined_orders',
        'unclaimed_rejections',
        'open_quality_claims',
        'pending_payments',
    ];

    public function overview(
        ?int $organization,
        bool $canReview = false
    ): array {
        return DB::transaction(function () use (
            $organization,
            $canReview
        ): array {
            $counts = [];

            foreach (self::TYPES as $type) {
                if ($type === 'pending_payments' && !$canReview) {
                    continue;
                }

                $counts[$type] = $this
                    ->query($type, $organization)
                    ->count();
            }

            return [
                'counts' => $counts,
                'checked_at' => now('UTC')->toISOString(),
                'read_only' => true,
            ];
        });
    }

    public function queue(
        int $organization,
        string $type,
        int $page,
        bool $canReview = false
    ) {
        if (!in_array($type, self::TYPES, true)) {
            throw ValidationException::withMessages([
                'type' => 'Unknown operations queue.',
            ]);
        }

        abort_if(
            $type === 'pending_payments' && !$canReview,
            403
        );

        return $this->query($type, $organization)
            ->orderByDesc('record_id')
            ->paginate(20, ['*'], 'page', $page);
    }

    private function scope(
        Builder $query,
        string $column,
        ?int $organization
    ): Builder {
        $query->join(
            'organizations as operation_org',
            'operation_org.id',
            '=',
            $column
        )->whereNull('operation_org.deleted_at');

        if ($organization !== null) {
            $query->where($column, $organization);
        }

        return $query;
    }

    private function query(
        string $type,
        ?int $organization
    ): Builder {
        if (in_array($type, [
            'submitted_requests',
            'approved_requests',
        ], true)) {
            $query = $this->scope(
                DB::table('purchase_requests as pr'),
                'pr.organization_id',
                $organization
            );

            if ($type === 'submitted_requests') {
                $query->where('pr.status', 'submitted');
            } else {
                $query->where('pr.status', 'approved')
                    ->whereExists(function ($line) {
                        $line->selectRaw('1')
                            ->from('purchase_request_lines as prl')
                            ->whereColumn(
                                'prl.purchase_request_id',
                                'pr.id'
                            )
                            ->whereRaw(
                                'prl.quantity_milli > (
                                    SELECT COALESCE(SUM(pol.quantity_milli), 0)
                                    FROM purchase_order_lines pol
                                    INNER JOIN purchase_orders po
                                        ON po.id = pol.purchase_order_id
                                    WHERE pol.purchase_request_line_id = prl.id
                                      AND po.purchase_request_id = pr.id
                                      AND po.organization_id = pr.organization_id
                                      AND po.status <> ?
                                )',
                                ['cancelled']
                            );
                    });
            }

            return $query->select([
                'pr.id as record_id',
                'pr.public_id as target_public_id',
                'pr.reference',
                'pr.status',
                'pr.required_at as due_date',
            ])->selectRaw("'requests' as target_tab");
        }

        if (in_array($type, [
            'draft_orders',
            'overdue_orders',
            'declined_orders',
        ], true)) {
            $query = $this->scope(
                DB::table('purchase_orders as po'),
                'po.organization_id',
                $organization
            );

            if ($type === 'draft_orders') {
                $query->where('po.status', 'draft');
            } else {
                $latest = DB::table('supplier_order_responses')
                    ->select('purchase_order_id')
                    ->selectRaw('MAX(id) as latest_id')
                    ->groupBy('purchase_order_id');

                $query->leftJoinSub(
                    $latest,
                    'latest',
                    'latest.purchase_order_id',
                    '=',
                    'po.id'
                )->leftJoin(
                    'supplier_order_responses as response',
                    'response.id',
                    '=',
                    'latest.latest_id'
                )->whereIn(
                    'po.status',
                    ['ordered', 'partially_received']
                );

                if ($type === 'declined_orders') {
                    $query->where('response.status', 'declined');
                } else {
                    $query->whereNotNull('po.expected_delivery_at')
                        ->where(
                            'po.expected_delivery_at',
                            '<',
                            now()->toDateString()
                        )->where(function ($response) {
                            $response->whereNull('response.status')
                                ->orWhere('response.status', '<>', 'declined');
                        });
                }
            }

            return $query->select([
                'po.id as record_id',
                'po.public_id as target_public_id',
                'po.reference',
                'po.status',
                'po.expected_delivery_at as due_date',
            ])->selectRaw("'orders' as target_tab");
        }

        if (in_array($type, [
            'unclaimed_rejections',
            'open_quality_claims',
        ], true)) {
            $query = DB::table('goods_receipt_lines as line')
                ->join(
                    'goods_receipts as receipt',
                    'receipt.id',
                    '=',
                    'line.goods_receipt_id'
                )
                ->join(
                    'purchase_orders as po',
                    'po.id',
                    '=',
                    'receipt.purchase_order_id'
                )
                ->join(
                    'purchase_order_lines as pol',
                    'pol.id',
                    '=',
                    'line.purchase_order_line_id'
                )
                ->join(
                    'product_variants as variant',
                    'variant.id',
                    '=',
                    'pol.product_variant_id'
                )
                ->leftJoin(
                    'procurement_quality_claims as claim',
                    'claim.goods_receipt_line_id',
                    '=',
                    'line.id'
                )
                ->whereColumn(
                    'po.organization_id',
                    'receipt.organization_id'
                )
                ->whereColumn('pol.purchase_order_id', 'po.id')
                ->whereColumn('receipt.warehouse_id', 'po.warehouse_id')
                ->where('receipt.status', 'posted')
                ->where('line.rejected_milli', '>', 0);

            $query = $this->scope(
                $query,
                'receipt.organization_id',
                $organization
            );

            if ($type === 'unclaimed_rejections') {
                $query->whereNull('claim.id')
                    ->selectRaw("'unclaimed' as status");
            } else {
                $query->whereIn('claim.status', [
                    'open', 'acknowledged', 'disputed',
                ])->addSelect('claim.status');
            }

            return $query->addSelect([
                'line.id as record_id',
                'receipt.public_id as target_public_id',
                'receipt.reference',
                'variant.sku as detail',
                'claim.public_id as claim_public_id',
            ])->selectRaw("'receipts' as target_tab");
        }

        return $this->scope(
            DB::table('procurement_payment_records as payment')
                ->join(
                    'procurement_payables as payable',
                    'payable.id',
                    '=',
                    'payment.procurement_payable_id'
                )
                ->join(
                    'purchase_orders as po',
                    'po.id',
                    '=',
                    'payable.purchase_order_id'
                )
                ->whereColumn(
                    'payable.organization_id',
                    'po.organization_id'
                )
                ->whereColumn(
                    'payable.supplier_profile_id',
                    'po.supplier_profile_id'
                )
                ->where('payment.status', 'pending_review'),
            'po.organization_id',
            $organization
        )->select([
            'payment.id as record_id',
            'po.public_id as target_public_id',
            'po.reference',
            'payment.status',
            'payment.public_id as detail',
        ])->selectRaw("'orders' as target_tab");
    }

    public function policyPlans(
        int $organization,
        int $page
    ) {
        return DB::table('procurement_reorder_policies')
            ->where('organization_id', $organization)
            ->where('is_active', true)
            ->orderBy('id')
            ->paginate(10, ['*'], 'page', $page)
            ->through(function ($policy) use ($organization) {
                $fields = [
                    'warehouse_id' => (int) $policy->warehouse_id,
                    'product_variant_id' => (int) $policy->product_variant_id,
                    'trigger_milli' => (int) $policy->trigger_milli,
                    'target_milli' => (int) $policy->target_milli,
                    'policy_public_id' => $policy->public_id,
                    'policy_version' => (int) $policy->version,
                ];

                try {
                    $plan = app(ProcurementPlanningService::class)
                        ->plan($organization, $fields);
                } catch (ValidationException | NotFoundHttpException) {
                    $plan = [
                        'can_create_draft' => false,
                        'recommended_milli' => 0,
                        'reason' => 'policy_unavailable',
                    ];
                }

                return [
                    'policy_public_id' => $policy->public_id,
                    'fields' => $fields,
                    'plan' => $plan,
                ];
            });
    }
}