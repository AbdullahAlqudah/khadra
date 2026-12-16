<?php

namespace App\Modules\Procurement\Services;

use App\Modules\Inventory\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GoodsReceiptService
{
    public function __construct(
        private StockService $stock
    ) {}

    public function index(int $organization, int $page = 1)
    {
        return DB::table('goods_receipts')
            ->where('organization_id', $organization)
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'page', $page);
    }

    public function show(int $organization, string $publicId): array
    {
        $receipt = DB::table('goods_receipts')
            ->where('organization_id', $organization)
            ->where('public_id', $publicId)
            ->first();

        abort_unless($receipt, 404);

        return [
            'receipt' => $receipt,
            'order_link' => DB::table('purchase_orders')
                ->where('organization_id', $organization)
                ->where('id', $receipt->purchase_order_id)
                ->first(['public_id', 'reference']),
            'lines' => DB::table('goods_receipt_lines as line')
                ->join('purchase_order_lines as pol', 'pol.id', '=', 'line.purchase_order_line_id')
                ->join('product_variants as variant', 'variant.id', '=', 'pol.product_variant_id')
                ->where('line.goods_receipt_id', $receipt->id)
                ->where('pol.purchase_order_id', $receipt->purchase_order_id)
                ->orderBy('line.id')
                ->get([
                    'line.*',
                    'variant.sku',
                    'variant.name_ar',
                    'variant.name_en',
                ]),
        ];
    }

    public function receive(
        int $organization,
        int $actor,
        array $fields
    ): array {
        $data = Validator::make($fields, [
            'purchase_order_public_id' => ['required', 'ulid'],
            'request_key' => [
                'required', 'string', 'max:80',
                'regex:/\A[a-z0-9][a-z0-9_-]{0,79}\z/',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.purchase_order_line_id' => [
                'required', 'integer', 'distinct', 'min:1',
            ],
            'lines.*.received_milli' => [
                'required', 'integer',
                'min:1', 'max:1000000000',
            ],
            'lines.*.accepted_milli' => [
                'required', 'integer',
                'min:0', 'max:1000000000',
            ],
            'lines.*.rejected_milli' => [
                'required', 'integer',
                'min:0', 'max:1000000000',
            ],
            'lines.*.batch_number' => [
                'nullable', 'string', 'max:100',
            ],
            'lines.*.manufactured_at' => [
                'nullable', 'date_format:Y-m-d',
                'before_or_equal:today',
            ],
            'lines.*.expires_at' => [
                'nullable', 'date_format:Y-m-d',
            ],
            'lines.*.inspection_notes' => [
                'nullable', 'string', 'max:2000',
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

            $order = DB::table('purchase_orders')
                ->where('organization_id', $organization)
                ->where('public_id', $data['purchase_order_public_id'])
                ->lockForUpdate()
                ->first();

            abort_unless($order, 404);

            $existing = DB::table('goods_receipts')
                ->where('organization_id', $organization)
                ->where('request_key', $data['request_key'])
                ->first();

            if ($existing) {
                if ((int) $existing->received_by !== $actor || (int) $existing->purchase_order_id !== (int) $order->id || $existing->notes !== ($data['notes'] ?? null)
                    || $this->receiptLines(DB::table('goods_receipt_lines')->where('goods_receipt_id', $existing->id)->get()->all())
                        !== $this->receiptLines($data['lines'])) {
                    $this->invalid('request_key', 'This key identifies a different goods receipt.');
                }

                return $this->show($organization, $existing->public_id);
            }

            $supplierResponse = DB::table('supplier_order_responses')
                ->where('purchase_order_id', $order->id)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $managed = app(SupplierOrderMappingService::class)
                ->managed((int) $order->id);

            if ($managed && !ProcurementWorkflowRules::canReceiveManagedStock(
                $order->status,
                $supplierResponse?->status
            )) {
                $this->invalid(
                    'status',
                    'Managed supplier stock must be dispatched before receipt.'
                );
            }

            if (!SupplierReceiptPolicy::allows(
                $order->status,
                $supplierResponse?->status
            )) {
                $this->invalid('status', 'Order cannot receive goods.');
            }

            abort_unless(
                DB::table('warehouses')
                    ->where('id', $order->warehouse_id)
                    ->where('organization_id', $organization)
                    ->where('is_active', true)
                    ->exists(),
                404
            );

            $publicId = (string) Str::ulid();

            $receiptId = DB::table('goods_receipts')->insertGetId([
                'public_id' => $publicId,
                'organization_id' => $organization,
                'purchase_order_id' => $order->id,
                'warehouse_id' => $order->warehouse_id,
                'received_by' => $actor,
                'reference' => 'GR-'.$publicId,
                'request_key' => $data['request_key'],
                'status' => 'posted',
                'received_at' => now(),
                'notes' => $data['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($data['lines'] as $line) {
                $orderLine = DB::table('purchase_order_lines')
                    ->where('purchase_order_id', $order->id)
                    ->where('id', $line['purchase_order_line_id'])
                    ->lockForUpdate()
                    ->first();

                abort_unless($orderLine, 404);

                $received = (int) $line['received_milli'];
                $accepted = (int) $line['accepted_milli'];
                $rejected = (int) $line['rejected_milli'];

                if (!(new ReceiptIntegrityRules())->validQuantities($received, $accepted, $rejected, (int) $orderLine->received_milli, (int) $orderLine->quantity_milli)) {
                    $this->invalid(
                        'lines',
                        'Invalid receipt quantities or order progress.'
                    );
                }

                if (
                    $received + $orderLine->received_milli
                    > $orderLine->quantity_milli
                ) {
                    $this->invalid(
                        'lines',
                        'Received quantity exceeds order quantity.'
                    );
                }

                if (
                    !empty($line['expires_at'])
                    && !empty($line['manufactured_at'])
                    && $line['expires_at'] < $line['manufactured_at']
                ) {
                    $this->invalid('lines', 'Invalid batch dates.');
                }

                if (
                    $accepted > 0
                    && !empty($line['expires_at'])
                    && $line['expires_at'] <= now()->toDateString()
                ) {
                    $this->invalid('lines', 'Expired goods cannot be accepted.');
                }

                if ($rejected > 0 && empty(trim($line['inspection_notes'] ?? ''))) {
                    $this->invalid('lines', 'Rejected goods require inspection notes.');
                }

                $balanceId = null;

                if ($accepted > 0) {
                    $balanceId = $this->balance(
                        $organization,
                        $order->warehouse_id,
                        $orderLine->product_variant_id
                    );
                }

                $receiptLineId = DB::table('goods_receipt_lines')->insertGetId([
                    'goods_receipt_id' => $receiptId,
                    'purchase_order_line_id' => $orderLine->id,
                    'stock_balance_id' => $balanceId,
                    'received_milli' => $received,
                    'accepted_milli' => $accepted,
                    'rejected_milli' => $rejected,
                    'batch_number' => $line['batch_number'] ?? null,
                    'manufactured_at' => $line['manufactured_at'] ?? null,
                    'expires_at' => $line['expires_at'] ?? null,
                    'inspection_notes' => $line['inspection_notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($accepted > 0) {
                    $reference = (new ReceiptIntegrityRules())
                        ->movementReference($publicId, $receiptLineId);

                    $this->stock->receivePurchase(
                        $organization,
                        $balanceId,
                        $accepted,
                        $reference,
                        $actor
                    );

                    app(
                        \App\Modules\Inventory\Services\ReceiptBatchService::class
                    )->record(
                        $balanceId,
                        $receiptLineId,
                        $accepted,
                        $line
                    );
                }

                DB::table('purchase_order_lines')
                    ->where('id', $orderLine->id)
                    ->update([
                        'received_milli' =>
                            $orderLine->received_milli + $received,
                        'updated_at' => now(),
                    ]);
            }

            $remaining = DB::table('purchase_order_lines')
                ->where('purchase_order_id', $order->id)
                ->whereColumn('received_milli', '<', 'quantity_milli')
                ->exists();

            DB::table('purchase_orders')
                ->where('id', $order->id)
                ->update([
                    'status' => $remaining
                        ? 'partially_received'
                        : 'received',
                    'completed_at' => $remaining ? null : now(),
                    'updated_at' => now(),
                ]);

            app(ProcurementPayableService::class)->synchronize(
                (int) $order->organization_id,
                (string) $order->public_id
            );

            return $this->show($organization, $publicId);
        }, 3);
    }

    private function receiptLines(array $lines): array
    {
        $normalized = [];
        foreach ($lines as $line) {
            $line = (array) $line;
            $normalized[(int) $line['purchase_order_line_id']] = [
                (int) $line['received_milli'], (int) $line['accepted_milli'], (int) $line['rejected_milli'],
                $line['batch_number'] ?? null, $line['manufactured_at'] ?? null, $line['expires_at'] ?? null,
                $line['inspection_notes'] ?? null,
            ];
        }
        ksort($normalized);

        return $normalized;
    }

    private function balance(
        int $organization,
        int $warehouse,
        int $variant
    ): int {
        DB::table('inventory_items')->insertOrIgnore([
            'public_id' => (string) Str::ulid(),
            'organization_id' => $organization,
            'product_variant_id' => $variant,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $item = DB::table('inventory_items')
            ->where('organization_id', $organization)
            ->where('product_variant_id', $variant)
            ->lockForUpdate()
            ->first();

        if (!$item || !$item->is_active) {
            $this->invalid('inventory', 'Inventory item is inactive.');
        }

        DB::table('stock_balances')->insertOrIgnore([
            'organization_id' => $organization,
            'warehouse_id' => $warehouse,
            'inventory_item_id' => $item->id,
            'on_hand_milli' => 0,
            'reserved_milli' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $balance = DB::table('stock_balances')
            ->where('organization_id', $organization)
            ->where('warehouse_id', $warehouse)
            ->where('inventory_item_id', $item->id)
            ->lockForUpdate()
            ->first();

        abort_unless($balance, 404);

        return (int) $balance->id;
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
