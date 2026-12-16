<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    public function index(int $organization, int $page = 1)
    {
        return DB::table('purchase_orders')
            ->where('organization_id', $organization)
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'page', $page);
    }

    public function show(int $organization, string $publicId): array
    {
        $order = DB::table('purchase_orders')
            ->where('organization_id', $organization)
            ->where('public_id', $publicId)
            ->first();

        abort_unless($order, 404);

        $supplierResponse = DB::table('supplier_order_responses')
            ->where('purchase_order_id', $order->id)
            ->orderByDesc('id')
            ->first([
                'public_id',
                'status',
                'notes',
                'tracking_reference',
                'created_at',
            ]);

        $hasReceipts = DB::table('goods_receipts')
            ->where('purchase_order_id', $order->id)
            ->exists();

        return [
            'order' => $order,
            'request_link' => DB::table('purchase_requests')
                ->where('organization_id', $organization)
                ->where('id', $order->purchase_request_id)
                ->first(['public_id', 'reference']),
            'related_receipts' => DB::table('goods_receipts')
                ->where('organization_id', $organization)
                ->where('purchase_order_id', $order->id)
                ->orderByDesc('id')
                ->limit(30)
                ->get(['public_id', 'reference', 'status', 'received_at']),
            'supplier_response' => $supplierResponse,
            'financial_summary' => DB::table('procurement_payables')
                ->where('purchase_order_id', $order->id)
                ->where('organization_id', $order->organization_id)
                ->first([
                    'public_id',
                    'accepted_amount_minor',
                    'paid_amount_minor',
                    'outstanding_amount_minor',
                    'currency_id',
                    'status',
                    'updated_at',
                ]),
            'workflow' => [
                'can_cancel' => ProcurementWorkflowRules::canCancel(
                    $order->status,
                    $supplierResponse?->status,
                    $hasReceipts
                ),
                'has_receipts' => $hasReceipts,
            ],
            'lines' => DB::table('purchase_order_lines as line')
                ->join('product_variants as variant', 'variant.id', '=', 'line.product_variant_id')
                ->where('line.purchase_order_id', $order->id)->orderBy('line.id')
                ->get(['line.*', 'variant.sku', 'variant.name_ar', 'variant.name_en']),
        ];
    }

    public function create(
        int $organization,
        int $actor,
        array $fields
    ): array {
        $data = Validator::make($fields, [
            'purchase_request_public_id' => [
                'required', 'ulid',
            ],
            'supplier_profile_id' => [
                'required', 'integer', 'min:1',
            ],
            'warehouse_id' => [
                'required', 'integer', 'min:1',
            ],
            'currency_id' => [
                'required', 'integer', 'min:1',
            ],
            'request_key' => [
                'required', 'string', 'max:80',
                'regex:/\A[a-z0-9][a-z0-9_-]{0,79}\z/',
            ],
            'expected_delivery_at' => [
                'nullable', 'date_format:Y-m-d',
                'after_or_equal:today',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.purchase_request_line_id' => [
                'required', 'integer', 'distinct', 'min:1',
            ],
            'lines.*.supplier_product_public_id' => [
                'nullable', 'ulid',
            ],
            'lines.*.supplier_unit' => [
                'nullable', 'string', 'max:40',
            ],
            'lines.*.quantity_milli' => [
                'required', 'integer',
                'min:1', 'max:1000000000',
            ],
            'lines.*.unit_price' => [
                'required', 'numeric',
                'decimal:0,6', 'min:0', 'max:1000000',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $organization, $actor, $data
        ) {
            abort_unless(
                DB::table('organizations')
                    ->where('id', $organization)
                    ->lockForUpdate()->first(),
                404
            );

            $request = DB::table('purchase_requests')
                ->where('organization_id', $organization)
                ->where('public_id', $data['purchase_request_public_id'])
                ->lockForUpdate()
                ->first();

            abort_unless($request, 404);

            $existing = DB::table('purchase_orders')
                ->where('organization_id', $organization)
                ->where('request_key', $data['request_key'])
                ->first();

            if ($existing) {
                $this->invalid(
                    'request_key',
                    'Order already exists: '.$existing->public_id
                );
            }

            if ($request->status !== 'approved') {
                $this->invalid(
                    'purchase_request',
                    'Purchase request must be approved.'
                );
            }

            $origin = DB::table('procurement_replenishment_origins')
                ->where('purchase_request_id', $request->id)
                ->first();

            if ($origin && (
                (int) $origin->organization_id !== $organization ||
                (int) $origin->warehouse_id !== (int) $data['warehouse_id']
            )) {
                $this->invalid(
                    'warehouse_id',
                    'This replenishment request is assigned to another warehouse.'
                );
            }

            abort_unless(
                DB::table('warehouses')
                    ->where('organization_id', $organization)
                    ->where('id', $data['warehouse_id'])
                    ->where('is_active', true)
                    ->exists(),
                404
            );

            if (!$this->suppliers()
                ->where('profile.id', $data['supplier_profile_id'])
                ->exists()) {
                $this->invalid('supplier_profile_id', 'Invalid supplier.');
            }

            $currency = DB::table('currencies')
                ->where('id', $data['currency_id'])
                ->where('is_active', true)
                ->first();

            if (!$currency) {
                $this->invalid('currency_id', 'Invalid currency.');
            }

            $scale = (int) $currency->decimal_places;

            if ($scale < 0 || $scale > 6) {
                $this->invalid('currency_id', 'Unsupported currency precision.');
            }

            $publicId = (string) Str::ulid();

            $orderId = DB::table('purchase_orders')->insertGetId([
                'public_id' => $publicId,
                'organization_id' => $organization,
                'purchase_request_id' => $request->id,
                'supplier_profile_id' => $data['supplier_profile_id'],
                'warehouse_id' => $data['warehouse_id'],
                'currency_id' => $data['currency_id'],
                'created_by' => $actor,
                'reference' => 'PO-'.$publicId,
                'request_key' => $data['request_key'],
                'status' => 'draft',
                'expected_delivery_at' => $data['expected_delivery_at'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($data['lines'] as $line) {
                $requestLine = DB::table('purchase_request_lines')
                    ->where('purchase_request_id', $request->id)
                    ->where('id', $line['purchase_request_line_id'])
                    ->lockForUpdate()
                    ->first();

                abort_unless($requestLine, 404);

                $allocated = DB::table('purchase_order_lines as lines')
                    ->join('purchase_orders as orders',
                        'orders.id', '=', 'lines.purchase_order_id')
                    ->where('lines.purchase_request_line_id', $requestLine->id)
                    ->where('orders.status', '!=', 'cancelled')
                    ->sum('lines.quantity_milli');

                if (
                    $allocated + $line['quantity_milli']
                    > $requestLine->quantity_milli
                ) {
                    $this->invalid(
                        'lines',
                        'Ordered quantity exceeds approved quantity.'
                    );
                }

                $amount = DB::selectOne(
                    'SELECT ROUND(
                        CAST(? AS DECIMAL(20,6))
                        * CAST(? AS DECIMAL(20,0))
                        / 1000, ?
                    ) AS amount',
                    [
                        (string) $line['unit_price'],
                        $line['quantity_milli'],
                        $scale,
                    ]
                )->amount;

                $mapping = app(SupplierOrderMappingService::class)->validate(
                    (int) $data['supplier_profile_id'],
                    (int) $requestLine->product_variant_id,
                    (int) $data['currency_id'],
                    $line['supplier_product_public_id'] ?? null,
                    $line['supplier_unit'] ?? null
                );

                DB::table('purchase_order_lines')->insert([
                    ...$mapping,
                    'purchase_order_id' => $orderId,
                    'purchase_request_line_id' => $requestLine->id,
                    'product_variant_id' => $requestLine->product_variant_id,
                    'quantity_milli' => $line['quantity_milli'],
                    'unit_price' => $line['unit_price'],
                    'line_total' => $amount,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            app(SupplierOrderMappingService::class)->managed($orderId);

            $total = DB::table('purchase_order_lines')
                ->where('purchase_order_id', $orderId)
                ->sum('line_total');

            DB::table('purchase_orders')
                ->where('id', $orderId)
                ->update([
                    'subtotal' => $total,
                    'grand_total' => $total,
                    'updated_at' => now(),
                ]);

            return $this->show($organization, $publicId);
        }, 3);
    }

    public function options(int $organization, string $search): array
    {
        $term = '%'.$search.'%';

        return [
            'suppliers' => $this->suppliers()
                ->where(fn (Builder $query) => $query->where('o.legal_name', 'like', $term)
                    ->orWhere('o.commercial_name', 'like', $term)->orWhere('u.name', 'like', $term))
                ->orderBy('profile.id')->limit(40)
                ->get(['profile.id', DB::raw('COALESCE(o.commercial_name, o.legal_name, u.name) AS name')]),
            'warehouses' => DB::table('warehouses')->where('organization_id', $organization)->where('is_active', true)
                ->where(fn (Builder $query) => $query->where('code', 'like', $term)->orWhere('name_en', 'like', $term)
                    ->orWhere('name_ar', 'like', $term))->orderBy('id')->limit(40)->get(['id', 'code', 'name_ar', 'name_en']),
            'variants' => DB::table('product_variants')->where('is_active', true)
                ->where(fn (Builder $query) => $query->where('sku', 'like', $term)->orWhere('name_en', 'like', $term)
                    ->orWhere('name_ar', 'like', $term))->orderBy('id')->limit(40)->get(['id', 'sku', 'name_ar', 'name_en']),
            'currencies' => DB::table('currencies')->where('is_active', true)->where('decimal_places', '<=', 6)
                ->orderBy('code')->get(['id', 'code']),
        ];
    }

    /**
     * Candidates are limited to the approved request, selected eligible supplier,
     * selected currency and active mapped products. Read only; issue still reserves stock.
     */
    public function supplierProductOptions(
        int $organization,
        string $purchaseRequest,
        int $supplier,
        int $currency,
        string $search = ''
    ): array {
        $request = DB::table('purchase_requests')
            ->where('organization_id', $organization)
            ->where('public_id', $purchaseRequest)
            ->first(['id', 'status']);

        abort_unless($request, 404);

        if ($request->status !== 'approved') {
            $this->invalid('purchase_request', 'Purchase request must be approved.');
        }

        if (!$this->suppliers()->where('profile.id', $supplier)->exists()) {
            $this->invalid('supplier_profile_id', 'Invalid supplier.');
        }

        if (!DB::table('currencies')->where('id', $currency)
            ->where('is_active', true)->whereBetween('decimal_places', [0, 6])->exists()) {
            $this->invalid('currency_id', 'Invalid currency.');
        }

        $variants = DB::table('purchase_request_lines')
            ->where('purchase_request_id', $request->id)
            ->distinct()->pluck('product_variant_id');

        // A ranked query caps each variant independently, so one large catalogue
        // cannot hide products for the other request lines. MariaDB 10.4 / MySQL 8.
        $ranked = DB::table('supplier_products')
            ->where('supplier_profile_id', $supplier)
            ->where('currency_id', $currency)
            ->where('status', 'active')
            ->whereIn('product_variant_id', $variants)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';
                $query->where(fn (Builder $fields) => $fields
                    ->where('sku', 'like', $term)
                    ->orWhere('name_ar', 'like', $term)
                    ->orWhere('name_en', 'like', $term));
            })
            ->select([
                'public_id', 'supplier_profile_id', 'currency_id', 'product_variant_id',
                'sku', 'name_ar', 'name_en', 'unit', 'unit_price',
                'available_quantity', 'minimum_order_quantity', 'lead_time_days',
            ])
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY product_variant_id ORDER BY id) AS candidate_rank');

        $rows = DB::query()->fromSub($ranked, 'ranked')
            ->where('candidate_rank', '<=', 21)
            ->orderBy('product_variant_id')->orderBy('candidate_rank')
            ->get();

        $more = $rows->filter(fn ($row) => (int) $row->candidate_rank === 21)
            ->pluck('product_variant_id')->map(fn ($id) => (int) $id)->values()->all();

        $items = $rows->filter(fn ($row) => (int) $row->candidate_rank <= 20)
            ->map(function ($row): array {
                $item = (array) $row;
                unset($item['candidate_rank']);
                return $item;
            })->values()->all();

        return [
            'items' => $items,
            'truncated_variant_ids' => $more,
            'stock_is_reserved_on_issue' => true,
        ];
    }

    private function suppliers(): Builder
    {
        return DB::table('supplier_profiles as profile')
            ->join('partner_activities as pa', 'pa.id', '=', 'profile.partner_activity_id')
            ->join('activities as a', 'a.id', '=', 'pa.activity_id')
            ->join('partners as p', 'p.id', '=', 'pa.partner_id')
            ->leftJoin('organizations as o', 'o.id', '=', 'p.organization_id')
            ->leftJoin('users as u', 'u.id', '=', 'p.user_id')
            ->where('a.code', 'supplier')->where('a.is_active', true)
            ->where('pa.status', 'active')->where('pa.approval_status', 'approved')->where('pa.verification_status', 'verified')
            ->where('pa.license_expires_at', '>', now()->utc())->whereNull('pa.suspended_at')
            ->where('p.status', 'active')->where('p.verification_status', 'verified')
            ->where(fn (Builder $query) => $query->where('o.status', 'active')->where('o.verification_status', 'verified')->whereNull('o.deleted_at')
                ->orWhere(fn (Builder $person) => $person->where('u.status', 'active')->whereNull('u.deleted_at')));
    }

    public function issue(
        int $organization,
        string $publicId
    ): array {
        return DB::transaction(function () use (
            $organization, $publicId
        ) {
            $order = $this->lock($organization, $publicId);

            if ($order->status === 'ordered') {
                return $this->show($organization, $publicId);
            }

            if ($order->status !== 'draft') {
                $this->invalid('status', 'Only draft orders can be issued.');
            }

            if (!$this->suppliers()
                ->where('profile.id', $order->supplier_profile_id)
                ->exists()) {
                $this->invalid(
                    'supplier_profile_id',
                    'The supplier is no longer eligible.'
                );
            }

            if (!DB::table('warehouses')
                ->where('id', $order->warehouse_id)
                ->where('organization_id', $organization)
                ->where('is_active', true)
                ->exists()) {
                $this->invalid(
                    'warehouse_id',
                    'The warehouse is no longer active.'
                );
            }

            if (!DB::table('currencies')
                ->where('id', $order->currency_id)
                ->where('is_active', true)
                ->exists()) {
                $this->invalid(
                    'currency_id',
                    'The order currency is no longer active.'
                );
            }

            if (!DB::table('purchase_order_lines')
                ->where('purchase_order_id', $order->id)
                ->exists()) {
                $this->invalid(
                    'lines',
                    'An empty purchase order cannot be issued.'
                );
            }

            DB::table('purchase_orders')
                ->where('id', $order->id)
                ->update([
                    'status' => 'ordered',
                    'ordered_at' => now(),
                    'updated_at' => now(),
                ]);

            if (app(SupplierOrderMappingService::class)->managed(
                (int) $order->id
            )) {
                app(SupplierReservationService::class)->reserve(
                    (int) $order->id,
                    (int) $order->supplier_profile_id
                );
            }

            return $this->show($organization, $publicId);
        }, 3);
    }

    public function cancel(
        int $organization,
        string $publicId
    ): array {
        return DB::transaction(function () use (
            $organization, $publicId
        ) {
            $order = $this->lock($organization, $publicId);

            if ($order->status === 'cancelled') {
                return $this->show($organization, $publicId);
            }

            $supplierStatus = DB::table('supplier_order_responses')
                ->where('purchase_order_id', $order->id)
                ->orderByDesc('id')
                ->value('status');

            $hasReceipts = DB::table('goods_receipts')
                ->where('purchase_order_id', $order->id)
                ->exists();

            if (!ProcurementWorkflowRules::canCancel(
                $order->status,
                $supplierStatus,
                $hasReceipts
            )) {
                $this->invalid('status', 'Order cannot be cancelled.');
            }

            app(SupplierReservationService::class)->release(
                (int) $order->id,
                (int) $order->supplier_profile_id
            );

            DB::table('purchase_orders')
                ->where('id', $order->id)
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => now(),
                ]);

            return $this->show($organization, $publicId);
        }, 3);
    }

    private function lock(int $organization, string $publicId): object
    {
        $order = DB::table('purchase_orders')
            ->where('organization_id', $organization)
            ->where('public_id', $publicId)
            ->lockForUpdate()
            ->first();

        abort_unless($order, 404);

        return $order;
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
