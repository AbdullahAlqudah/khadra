<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ProcurementQualityClaimService
{
    private function rejectedLines()
    {
        return DB::table('goods_receipt_lines as line')
            ->join('goods_receipts as receipt', 'receipt.id', '=', 'line.goods_receipt_id')
            ->join('purchase_order_lines as pol', 'pol.id', '=', 'line.purchase_order_line_id')
            ->join('purchase_orders as po', 'po.id', '=', 'receipt.purchase_order_id')
            ->join('product_variants as variant', 'variant.id', '=', 'pol.product_variant_id')
            ->join('units as unit', 'unit.id', '=', 'variant.unit_id')
            ->leftJoin('procurement_quality_claims as claim', 'claim.goods_receipt_line_id', '=', 'line.id')
            ->where('receipt.status', 'posted')
            ->where('line.rejected_milli', '>', 0)
            ->whereColumn('pol.purchase_order_id', 'po.id')
            ->whereColumn('receipt.organization_id', 'po.organization_id')
            ->whereColumn('receipt.warehouse_id', 'po.warehouse_id');
    }

    private function columns(): array
    {
        return [
            'receipt.reference as receipt_reference',
            'receipt.public_id as receipt_public_id',
            'po.reference as order_reference',
            'po.public_id as order_public_id',
            'variant.sku',
            'variant.name_ar',
            'variant.name_en',
            'unit.symbol as unit',
            'line.rejected_milli',
            'line.inspection_notes',
            'claim.public_id as claim_public_id',
            'claim.status',
            'claim.quantity_milli',
            'claim.opened_notes',
            'claim.supplier_decision',
            'claim.supplier_notes',
            'claim.responded_at',
            'claim.resolution',
            'claim.return_reference',
            'claim.resolution_notes',
            'claim.closed_at',
        ];
    }

    public function queue(
        int $organization,
        int $actor,
        string $status,
        int $page
    ) {
        $query = $this->rejectedLines()
            ->where('po.organization_id', $organization);

        if ($status === 'unclaimed') {
            $query->whereNull('claim.id');
        } elseif ($status !== 'all') {
            $query->where('claim.status', $status);
        }

        return $query->select([
            ...$this->columns(),
            'line.id as receipt_line_id',
        ])->selectRaw(
            'CASE WHEN claim.id IS NOT NULL
             AND claim.status <> ?
             AND claim.opened_by <> ?
             AND (claim.responded_by IS NULL OR claim.responded_by <> ?)
             THEN 1 ELSE 0 END AS can_close',
            ['closed', $actor, $actor]
        )->orderByDesc('line.id')
            ->paginate(20, ['*'], 'page', $page);
    }

    public function supplierClaims(
        int $supplier,
        string $order,
        int $page
    ) {
        abort_unless(
            DB::table('purchase_orders')
                ->where('public_id', $order)
                ->where('supplier_profile_id', $supplier)
                ->where('status', '!=', 'draft')
                ->exists(),
            404
        );

        return $this->rejectedLines()
            ->where('po.supplier_profile_id', $supplier)
            ->where('po.public_id', $order)
            ->whereNotNull('claim.id')
            ->orderByDesc('claim.id')
            ->paginate(20, $this->columns(), 'page', $page);
    }

    public function open(
        int $organization,
        int $actor,
        array $fields
    ): object {
        $fields['notes'] = is_string($fields['notes'] ?? null)
            ? trim($fields['notes']) : null;

        $data = Validator::make($fields, [
            'receipt_line_id' => ['required', 'integer', 'min:1'],
            'notes' => ['required', 'string', 'min:3', 'max:2000'],
        ])->validate();

        return DB::transaction(function () use ($organization, $actor, $data) {

            $line = $this->rejectedLines()
                ->where('po.organization_id', $organization)
                ->where('line.id', $data['receipt_line_id'])
                ->lockForUpdate()
                ->first([
                    'line.id',
                    'line.rejected_milli',
                    'line.received_milli',
                    'line.accepted_milli',
                ]);

            abort_unless($line, 404);

            if (!(new ReceiptQualityPolicy())->valid(
                (int) $line->received_milli,
                (int) $line->accepted_milli,
                (int) $line->rejected_milli
            )) {
                $this->invalid('Receipt quantities are inconsistent.');
            }

            $existing = DB::table('procurement_quality_claims')
                ->where('goods_receipt_line_id', $line->id)
                ->lockForUpdate()->first();

            if ($existing) {
                if (
                    (int) $existing->opened_by === $actor &&
                    $existing->opened_notes === $data['notes']
                ) {
                    return $existing;
                }

                $this->invalid('A claim already exists for this receipt line.');
            }

            $id = DB::table('procurement_quality_claims')->insertGetId([
                'public_id' => (string) Str::ulid(),
                'goods_receipt_line_id' => $line->id,
                'quantity_milli' => $line->rejected_milli,
                'status' => 'open',
                'opened_by' => $actor,
                'opened_notes' => $data['notes'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->event($id, $actor, 'opened', 'open', $data['notes']);

            return $this->findById($id);
        }, 3);
    }

    public function respond(
        int $supplier,
        int $actor,
        string $order,
        string $claim,
        array $fields
    ): object {
        $fields['notes'] = is_string($fields['notes'] ?? null)
            ? trim($fields['notes']) : null;

        $data = Validator::make($fields, [
            'decision' => ['required', 'in:acknowledged,disputed'],
            'notes' => ['required', 'string', 'min:3', 'max:2000'],
        ])->validate();

        return DB::transaction(function () use (
            $supplier, $actor, $order, $claim, $data
        ) {
            $record = $this->rejectedLines()
                ->where('po.supplier_profile_id', $supplier)
                ->where('po.public_id', $order)
                ->where('claim.public_id', $claim)
                ->lockForUpdate()
                ->first(['claim.*']);

            abort_unless($record, 404);

            if (
                (int) $record->responded_by === $actor &&
                $record->supplier_decision === $data['decision'] &&
                $record->supplier_notes === $data['notes']
            ) {
                return (object) [
                    'public_id' => $record->public_id,
                    'status' => $record->status,
                ];
            }

            if (
                $record->status !== 'open' ||
                (int) $record->opened_by === $actor
            ) {
                $this->invalid('This claim cannot be answered by this actor.');
            }

            DB::table('procurement_quality_claims')
                ->where('id', $record->id)
                ->update([
                    'status' => $data['decision'],
                    'supplier_decision' => $data['decision'],
                    'supplier_notes' => $data['notes'],
                    'responded_by' => $actor,
                    'responded_at' => now(),
                    'updated_at' => now(),
                ]);

            $this->event(
                $record->id,
                $actor,
                'supplier_response',
                $data['decision'],
                $data['notes']
            );

            return (object) [
                'public_id' => $record->public_id,
                'status' => $data['decision'],
            ];
        }, 3);
    }

    public function close(
        int $organization,
        int $actor,
        string $claim,
        array $fields
    ): object {
        $fields['notes'] = is_string($fields['notes'] ?? null)
            ? trim($fields['notes']) : null;

        $fields['return_reference'] = is_string($fields['return_reference'] ?? null)
            ? trim($fields['return_reference']) : null;

        $data = Validator::make($fields, [
            'resolution' => ['required', 'in:returned,acknowledged_no_return,unresolved'],
            'notes' => ['required', 'string', 'min:3', 'max:2000'],
            'return_reference' => [
                'nullable', 'string', 'min:3', 'max:150',
                'required_if:resolution,returned',
                'prohibited_unless:resolution,returned',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $organization, $actor, $claim, $data
        ) {
            $record = $this->rejectedLines()
                ->where('po.organization_id', $organization)
                ->where('claim.public_id', $claim)
                ->lockForUpdate()
                ->first(['claim.*']);

            abort_unless($record, 404);

            $reference = $data['resolution'] === 'returned'
                ? $data['return_reference'] : null;

            if (
                $record->status === 'closed' &&
                (int) $record->reviewed_by === $actor &&
                $record->resolution === $data['resolution'] &&
                $record->resolution_notes === $data['notes'] &&
                $record->return_reference === $reference
            ) {
                return $record;
            }

            if (
                $record->status === 'closed' ||
                (int) $record->opened_by === $actor ||
                (int) $record->responded_by === $actor
            ) {
                $this->invalid('Independent review is required.');
            }

            if (
                $data['resolution'] !== 'unresolved' &&
                $record->status !== 'acknowledged'
            ) {
                $this->invalid('Supplier acknowledgement is required.');
            }

            DB::table('procurement_quality_claims')
                ->where('id', $record->id)
                ->update([
                    'status' => 'closed',
                    'reviewed_by' => $actor,
                    'resolution' => $data['resolution'],
                    'resolution_notes' => $data['notes'],
                    'return_reference' => $reference,
                    'closed_at' => now(),
                    'updated_at' => now(),
                ]);

            $this->event(
                $record->id,
                $actor,
                'closed',
                'closed',
                $data['notes']
            );

            return $this->findById($record->id);
        }, 3);
    }

    private function event(
        int $claim,
        int $actor,
        string $event,
        string $status,
        string $notes
    ): void {
        DB::table('procurement_quality_claim_events')->insert([
            'claim_id' => $claim,
            'actor_user_id' => $actor,
            'event_type' => $event,
            'status' => $status,
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }

    private function findById(int $id): object
    {
        return DB::table('procurement_quality_claims')
            ->where('id', $id)->first();
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages([
            'claim' => $message,
        ]);
    }
}
