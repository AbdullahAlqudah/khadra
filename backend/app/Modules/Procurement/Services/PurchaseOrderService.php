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

        return [
            'order' => $order,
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

                DB::table('purchase_order_lines')->insert([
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

            if (!in_array($order->status, ['draft', 'ordered'], true)) {
                $this->invalid('status', 'Order cannot be cancelled.');
            }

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
