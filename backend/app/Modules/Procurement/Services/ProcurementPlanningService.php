<?php

namespace App\Modules\Procurement\Services;

use App\Modules\Inventory\Services\EligibleStockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ProcurementPlanningService
{
    public function plan(int $organization, array $fields): array
    {
        $data = Validator::make($fields, [
            'warehouse_id' => ['required', 'integer', 'min:1'],
            'product_variant_id' => ['required', 'integer', 'min:1'],
            'trigger_milli' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'target_milli' => ['required', 'integer', 'min:1', 'max:1000000000', 'gt:trigger_milli'],
            'policy_public_id' => ['nullable', 'ulid', 'required_with:policy_version'],
            'policy_version' => ['nullable', 'integer', 'min:1', 'required_with:policy_public_id'],
        ])->validate();

        $warehouse = DB::table('warehouses')
            ->where('organization_id', $organization)
            ->where('id', $data['warehouse_id'])
            ->where('is_active', true)
            ->first();

        abort_unless($warehouse, 404);

        $variant = DB::table('product_variants as variant')
            ->join('units', 'units.id', '=', 'variant.unit_id')
            ->where('variant.id', $data['product_variant_id'])
            ->where('variant.is_active', true)
            ->first([
                'variant.id',
                'variant.sku',
                'variant.name_ar',
                'variant.name_en',
                'units.symbol as unit',
            ]);

        abort_unless($variant, 404);

        $policy = null;

        if (!empty($data['policy_public_id'])) {
            $policy = DB::table('procurement_reorder_policies')
                ->where('public_id', $data['policy_public_id'])
                ->where('organization_id', $organization)
                ->where('warehouse_id', $warehouse->id)
                ->where('product_variant_id', $variant->id)
                ->where('is_active', true)
                ->first();

            if (
                !$policy ||
                (int) $policy->version !== (int) $data['policy_version'] ||
                (int) $policy->trigger_milli !== (int) $data['trigger_milli'] ||
                (int) $policy->target_milli !== (int) $data['target_milli']
            ) {
                throw ValidationException::withMessages([
                    'policy' => 'The reorder policy is inactive or has changed. Reload it before continuing.',
                ]);
            }
        }

        $item = DB::table('inventory_items')
            ->where('organization_id', $organization)
            ->where('product_variant_id', $variant->id)
            ->first();

        if ($item && !$item->is_active) {
            throw ValidationException::withMessages([
                'product_variant_id' => 'Inventory item is inactive.',
            ]);
        }

        $balance = $item
            ? DB::table('stock_balances')
                ->where('organization_id', $organization)
                ->where('warehouse_id', $warehouse->id)
                ->where('inventory_item_id', $item->id)
                ->first()
            : null;

        $stock = $balance
            ? app(EligibleStockService::class)->inspect(
                $organization,
                (int) $balance->id
            )
            : [
                'consistent' => true,
                'on_hand_milli' => 0,
                'reserved_milli' => 0,
                'eligible_milli' => 0,
                'expired_milli' => 0,
                'unavailable_milli' => 0,
            ];

        $latestResponses = DB::table('supplier_order_responses')
            ->select('purchase_order_id')
            ->selectRaw('MAX(id) AS latest_id')
            ->groupBy('purchase_order_id');

        $orderLines = DB::table('purchase_order_lines as pol')
            ->join('purchase_orders as po', 'po.id', '=', 'pol.purchase_order_id')
            ->where('po.organization_id', $organization)
            ->where('po.warehouse_id', $warehouse->id)
            ->where('pol.product_variant_id', $variant->id);

        $remainingExpression = DB::raw(
            'GREATEST(CAST(pol.quantity_milli AS SIGNED) - CAST(pol.received_milli AS SIGNED), 0)'
        );

        $incoming = (int) (clone $orderLines)
            ->leftJoinSub(
                $latestResponses,
                'latest',
                'latest.purchase_order_id',
                '=',
                'po.id'
            )
            ->leftJoin(
                'supplier_order_responses as response',
                'response.id',
                '=',
                'latest.latest_id'
            )
            ->whereIn('po.status', ['ordered', 'partially_received'])
            ->where(function ($query) {
                $query->whereNull('response.status')
                    ->orWhere('response.status', '!=', 'declined');
            })
            ->sum($remainingExpression);

        $draftOrders = (int) (clone $orderLines)
            ->where('po.status', 'draft')
            ->sum('pol.quantity_milli');

        $allocations = DB::table('purchase_order_lines as pol')
            ->join('purchase_orders as po', 'po.id', '=', 'pol.purchase_order_id')
            ->where('po.organization_id', $organization)
            ->where('po.status', '!=', 'cancelled')
            ->groupBy('pol.purchase_request_line_id')
            ->select('pol.purchase_request_line_id')
            ->selectRaw('SUM(pol.quantity_milli) AS quantity');

        $openRequests = (int) DB::table('purchase_request_lines as line')
            ->join('purchase_requests as request', 'request.id', '=', 'line.purchase_request_id')
            ->leftJoinSub(
                $allocations,
                'allocation',
                'allocation.purchase_request_line_id',
                '=',
                'line.id'
            )
            ->leftJoin(
                'procurement_replenishment_origins as origin',
                'origin.purchase_request_id',
                '=',
                'request.id'
            )
            ->where(function ($query) use ($warehouse) {
                $query->whereNull('origin.purchase_request_id')
                    ->orWhere('origin.warehouse_id', $warehouse->id);
            })
            ->where('request.organization_id', $organization)
            ->where('line.product_variant_id', $variant->id)
            ->whereIn('request.status', ['draft', 'submitted', 'approved'])
            ->sum(DB::raw(
                'GREATEST(CAST(line.quantity_milli AS SIGNED) - CAST(COALESCE(allocation.quantity, 0) AS SIGNED), 0)'
            ));

        $projected = (int) $stock['eligible_milli'] + $incoming;

        $recommended = $stock['consistent']
            && $projected <= (int) $data['trigger_milli']
            ? max(0, (int) $data['target_milli'] - $projected)
            : 0;

        $reason = match (true) {
            !$stock['consistent'] => 'inventory_inconsistent',
            $openRequests > 0 => 'open_purchase_requests',
            $draftOrders > 0 => 'draft_purchase_orders',
            $recommended === 0 => 'sufficient_stock',
            default => 'replenishment_required',
        };

        return [
            'policy' => $policy ? [
                'id' => $policy->id,
                'public_id' => $policy->public_id,
                'version' => (int) $policy->version,
            ] : null,
            'warehouse' => [
                'id' => $warehouse->id,
                'public_id' => $warehouse->public_id,
                'code' => $warehouse->code,
            ],
            'variant' => $variant,
            'stock' => $stock,
            'incoming_milli' => $incoming,
            'draft_orders_milli' => $draftOrders,
            'open_requests_milli' => $openRequests,
            'projected_milli' => $projected,
            'trigger_milli' => (int) $data['trigger_milli'],
            'target_milli' => (int) $data['target_milli'],
            'recommended_milli' => $recommended,
            'can_create_draft' => $reason === 'replenishment_required',
            'reason' => $reason,
        ];
    }

    public function createDraft(
        int $organization,
        int $actor,
        array $fields
    ): array {
        $validation = Validator::make($fields, [
            'expected_quantity_milli' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ])->validate();

        return DB::transaction(function () use (
            $organization,
            $actor,
            $fields,
            $validation
        ) {
            abort_unless(
                DB::table('organizations')
                    ->where('id', $organization)
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->first(['id']),
                404
            );

            $plan = $this->plan($organization, $fields);

            if (
                !$plan['can_create_draft']
                || $plan['recommended_milli'] !== (int) $validation['expected_quantity_milli']
            ) {
                throw ValidationException::withMessages([
                    'replenishment' => 'Stock or procurement commitments changed. Refresh the plan before creating a request.',
                ]);
            }

            $notes = sprintf(
                'Replenishment plan: warehouse %s (%s); trigger %d milli; target %d milli; projected %d milli.',
                $plan['warehouse']['code'],
                $plan['warehouse']['public_id'],
                $plan['trigger_milli'],
                $plan['target_milli'],
                $plan['projected_milli']
            );

            $draft = app(PurchaseRequestService::class)->create(
                $organization,
                $actor,
                [
                    'notes' => $notes,
                    'lines' => [[
                        'product_variant_id' => $plan['variant']->id,
                        'quantity_milli' => $plan['recommended_milli'],
                    ]],
                ]
            );

            DB::table('procurement_replenishment_origins')->insert([
                'purchase_request_id' => $draft['request']->id,
                'organization_id' => $organization,
                'warehouse_id' => $plan['warehouse']['id'],
                'product_variant_id' => $plan['variant']->id,
                'reorder_policy_id' => $plan['policy']['id'] ?? null,
                'policy_version' => $plan['policy']['version'] ?? null,
                'trigger_milli' => $plan['trigger_milli'],
                'target_milli' => $plan['target_milli'],
                'projected_milli' => $plan['projected_milli'],
                'recommended_milli' => $plan['recommended_milli'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return app(PurchaseRequestService::class)->show(
                $organization,
                $draft['request']->public_id
            );
        }, 3);
    }

    public function performance(
        int $organization,
        int $days,
        int $page
    ) {
        $today = now()->toDateString();
        $since = now()->subDays($days - 1)->startOfDay();

        $orders = DB::table('purchase_orders as po')
            ->where('po.organization_id', $organization)
            ->whereNotNull('po.ordered_at')
            ->whereBetween('po.ordered_at', [$since, now()]);

        $totals = (clone $orders)
            ->groupBy('po.supplier_profile_id')
            ->select('po.supplier_profile_id')
            ->selectRaw('COUNT(*) AS issued_orders')
            ->selectRaw("SUM(CASE WHEN po.status = 'received' THEN 1 ELSE 0 END) AS completed_orders")
            ->selectRaw("SUM(CASE WHEN po.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_orders")
            ->selectRaw("SUM(CASE WHEN po.status IN ('ordered', 'partially_received') AND po.expected_delivery_at < ? THEN 1 ELSE 0 END) AS overdue_orders", [$today])
            ->selectRaw("SUM(CASE WHEN po.status = 'received' AND po.completed_at IS NOT NULL AND po.expected_delivery_at IS NOT NULL THEN 1 ELSE 0 END) AS dated_completed_orders")
            ->selectRaw("SUM(CASE WHEN po.status = 'received' AND DATE(po.completed_at) <= po.expected_delivery_at THEN 1 ELSE 0 END) AS on_time_orders");

        $declines = (clone $orders)
            ->join('supplier_order_responses as response', 'response.purchase_order_id', '=', 'po.id')
            ->where('response.status', 'declined')
            ->groupBy('po.supplier_profile_id')
            ->select('po.supplier_profile_id')
            ->selectRaw('COUNT(DISTINCT po.id) AS declined_orders');

        $quality = (clone $orders)
            ->join('goods_receipts as receipt', 'receipt.purchase_order_id', '=', 'po.id')
            ->join('goods_receipt_lines as line', 'line.goods_receipt_id', '=', 'receipt.id')
            ->where('receipt.organization_id', $organization)
            ->where('receipt.status', 'posted')
            ->groupBy('po.supplier_profile_id')
            ->select('po.supplier_profile_id')
            ->selectRaw('COUNT(*) AS receipt_lines')
            ->selectRaw('SUM(CASE WHEN line.rejected_milli > 0 THEN 1 ELSE 0 END) AS rejected_lines');

        return DB::query()
            ->fromSub($totals, 'stats')
            ->join('supplier_profiles as profile', 'profile.id', '=', 'stats.supplier_profile_id')
            ->join('partner_activities as activity', 'activity.id', '=', 'profile.partner_activity_id')
            ->join('partners as partner', 'partner.id', '=', 'activity.partner_id')
            ->leftJoin('organizations as org', 'org.id', '=', 'partner.organization_id')
            ->leftJoin('users as user', 'user.id', '=', 'partner.user_id')
            ->leftJoinSub($declines, 'declines', 'declines.supplier_profile_id', '=', 'stats.supplier_profile_id')
            ->leftJoinSub($quality, 'quality', 'quality.supplier_profile_id', '=', 'stats.supplier_profile_id')
            ->orderByDesc('stats.issued_orders')
            ->orderBy('stats.supplier_profile_id')
            ->paginate(20, [
                'stats.*',
                DB::raw("COALESCE(org.commercial_name, org.legal_name, user.name, CONCAT('Supplier #', stats.supplier_profile_id)) AS supplier_name"),
                DB::raw('COALESCE(declines.declined_orders, 0) AS declined_orders'),
                DB::raw('COALESCE(quality.receipt_lines, 0) AS receipt_lines'),
                DB::raw('COALESCE(quality.rejected_lines, 0) AS rejected_lines'),
            ], 'page', $page);
    }
}
