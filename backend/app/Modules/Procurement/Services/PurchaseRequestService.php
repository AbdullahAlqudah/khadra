<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PurchaseRequestService
{
    public function index(int $organization, int $page = 1)
    {
        return DB::table('purchase_requests')
            ->where('organization_id', $organization)
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'page', $page);
    }

    public function show(
        int $organization,
        string $publicId
    ): array {
        $request = DB::table('purchase_requests')
            ->where('organization_id', $organization)
            ->where('public_id', $publicId)
            ->first();

        abort_unless($request, 404);

        $lines = DB::table('purchase_request_lines as line')
            ->join('product_variants as variant', 'variant.id', '=', 'line.product_variant_id')
            ->where('line.purchase_request_id', $request->id)->orderBy('line.id')
            ->get(['line.*', 'variant.sku', 'variant.name_ar', 'variant.name_en']);

        $allocated = DB::table('purchase_order_lines as line')
            ->join('purchase_orders as orders', 'orders.id', '=', 'line.purchase_order_id')
            ->where('orders.organization_id', $organization)
            ->where('orders.purchase_request_id', $request->id)
            ->where('orders.status', '!=', 'cancelled')
            ->groupBy('line.purchase_request_line_id')
            ->selectRaw(
                'line.purchase_request_line_id, SUM(line.quantity_milli) AS allocated_milli'
            )
            ->pluck('allocated_milli', 'purchase_request_line_id');

        foreach ($lines as $line) {
            $line->allocated_milli = (int) ($allocated[$line->id] ?? 0);
            $line->remaining_milli = max(
                0,
                (int) $line->quantity_milli - $line->allocated_milli
            );
        }

        return [
            'request' => $request,
            'replenishment_origin' => DB::table('procurement_replenishment_origins as origin')
                ->join('warehouses as w', 'w.id', '=', 'origin.warehouse_id')
                ->where('origin.purchase_request_id', $request->id)
                ->where('origin.organization_id', $organization)
                ->where('w.organization_id', $organization)
                ->first([
                    'origin.*',
                    'w.code as warehouse_code',
                    'w.name_ar as warehouse_name_ar',
                    'w.name_en as warehouse_name_en',
                ]),
            'lines' => $lines,
            'related_orders' => DB::table('purchase_orders')
                ->where('organization_id', $organization)
                ->where('purchase_request_id', $request->id)
                ->orderByDesc('id')
                ->limit(30)
                ->get(['public_id', 'reference', 'status']),
        ];
    }

    public function create(
        int $organization,
        int $actor,
        array $fields
    ): array {
        $data = Validator::make($fields, [
            'required_at' => [
                'nullable', 'date_format:Y-m-d',
                'after_or_equal:today',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.product_variant_id' => [
                'required', 'integer', 'distinct', 'min:1',
            ],
            'lines.*.quantity_milli' => [
                'required', 'integer',
                'min:1', 'max:1000000000000',
            ],
            'lines.*.notes' => [
                'nullable', 'string', 'max:2000',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $organization, $actor, $data
        ) {
            $publicId = (string) Str::ulid();

            $id = DB::table('purchase_requests')->insertGetId([
                'public_id' => $publicId,
                'organization_id' => $organization,
                'requested_by' => $actor,
                'reference' => 'PR-'.$publicId,
                'status' => 'draft',
                'required_at' => $data['required_at'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($data['lines'] as $line) {
                $exists = DB::table('product_variants')
                    ->where('id', $line['product_variant_id'])
                    ->where('is_active', true)
                    ->exists();

                if (!$exists) {
                    throw ValidationException::withMessages([
                        'lines' => 'Invalid or inactive product variant.',
                    ]);
                }

                DB::table('purchase_request_lines')->insert([
                    'purchase_request_id' => $id,
                    'product_variant_id' => $line['product_variant_id'],
                    'quantity_milli' => $line['quantity_milli'],
                    'notes' => $line['notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $this->show($organization, $publicId);
        }, 3);
    }

    public function submit(
        int $organization,
        string $publicId,
        int $actor
    ): array {
        return DB::transaction(function () use (
            $organization, $publicId, $actor
        ) {
            $request = $this->lock($organization, $publicId);

            abort_unless(
                (int) $request->requested_by === $actor,
                403
            );

            if ($request->status === 'submitted') {
                return $this->show($organization, $publicId);
            }

            $this->requireStatus($request, ['draft']);

            $this->update($request->id, [
                'status' => 'submitted',
                'submitted_at' => now(),
            ]);

            return $this->show($organization, $publicId);
        }, 3);
    }

    public function decide(
        int $organization,
        string $publicId,
        int $actor,
        string $decision,
        ?string $reason = null
    ): array {
        Validator::make([
            'decision' => $decision,
            'reason' => $reason,
        ], [
            'decision' => ['required', 'in:approved,rejected'],
            'reason' => [
                'required_if:decision,rejected',
                'nullable', 'string', 'max:2000',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $organization, $publicId, $actor,
            $decision, $reason
        ) {
            $request = $this->lock($organization, $publicId);

            if ((int) $request->requested_by === $actor) {
                throw ValidationException::withMessages([
                    'decision' => 'Self-approval is not allowed.',
                ]);
            }

            if (
                $request->status === $decision
                && (int) $request->approved_by === $actor
                && $request->decision_reason === $reason
            ) {
                return $this->show($organization, $publicId);
            }

            $this->requireStatus($request, ['submitted']);

            $this->update($request->id, [
                'status' => $decision,
                'approved_by' => $actor,
                'decision_reason' => $reason,
                'decided_at' => now(),
            ]);

            return $this->show($organization, $publicId);
        }, 3);
    }

    public function cancel(
        int $organization,
        string $publicId,
        int $actor
    ): array {
        return DB::transaction(function () use (
            $organization, $publicId, $actor
        ) {
            $request = $this->lock($organization, $publicId);

            abort_unless(
                (int) $request->requested_by === $actor,
                403
            );

            if ($request->status === 'cancelled') {
                return $this->show($organization, $publicId);
            }

            $this->requireStatus($request, [
                'draft', 'submitted',
            ]);

            $this->update($request->id, [
                'status' => 'cancelled',
            ]);

            return $this->show($organization, $publicId);
        }, 3);
    }

    private function lock(
        int $organization,
        string $publicId
    ): object {
        $request = DB::table('purchase_requests')
            ->where('organization_id', $organization)
            ->where('public_id', $publicId)
            ->lockForUpdate()
            ->first();

        abort_unless($request, 404);

        return $request;
    }

    private function requireStatus(
        object $request,
        array $allowed
    ): void {
        if (!in_array($request->status, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => 'Invalid purchase request transition.',
            ]);
        }
    }

    private function update(int $id, array $fields): void
    {
        DB::table('purchase_requests')
            ->where('id', $id)
            ->update([
                ...$fields,
                'updated_at' => now(),
            ]);
    }
}
