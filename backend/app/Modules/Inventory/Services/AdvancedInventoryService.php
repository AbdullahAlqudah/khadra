<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AdvancedInventoryService
{
    public function __construct(
        private StockService $stock
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Material Issues
    |--------------------------------------------------------------------------
    */

    public function postIssue(
        int $organization,
        string $publicId,
        int $actor
    ): object {
        return DB::transaction(function () use (
            $organization, $publicId, $actor
        ) {
            $document = $this->lockDocument(
                'material_issues',
                $organization,
                $publicId
            );

            if ($document->status === 'posted') {
                return $document;
            }

            $this->requireDraft($document);

            $this->requireDifferentActor(
                (int) $document->issued_by,
                $actor
            );

            $lines = DB::table('material_issue_lines')
                ->where('material_issue_id', $document->id)
                ->orderBy('stock_balance_id')
                ->lockForUpdate()
                ->get();

            if ($lines->isEmpty()) {
                $this->fail('lines', 'Material issue has no lines.');
            }

            foreach ($lines as $line) {
                $balance = $this->lockBalance(
                    $organization,
                    (int) $line->stock_balance_id,
                    (int) $document->warehouse_id
                );

                $quantity = (int) $line->quantity_milli;

                $this->validateQuantity($quantity);

                $this->ensureUntrackedBalance($balance->id);

                $this->stock->adjust(
                    $organization,
                    (int) $balance->id,
                    -$quantity,
                    'adv:issue:'.$document->id.':'.$line->id,
                    'Material issue '.$document->reference,
                    $actor
                );
            }

            DB::table('material_issues')
                ->where('id', $document->id)
                ->update([
                    'status' => 'posted',
                    'approved_by' => $actor,
                    'issued_at' => now(),
                    'updated_at' => now(),
                ]);

            return $this->lockDocument(
                'material_issues',
                $organization,
                $publicId
            );
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Material Returns
    |--------------------------------------------------------------------------
    */

    public function postReturn(
        int $organization,
        string $publicId,
        int $actor
    ): object {
        return DB::transaction(function () use (
            $organization, $publicId, $actor
        ) {
            $document = $this->lockDocument(
                'material_returns',
                $organization,
                $publicId
            );

            if ($document->status === 'posted') {
                return $document;
            }

            $this->requireDraft($document);

            $issue = DB::table('material_issues')
                ->where('organization_id', $organization)
                ->where('id', $document->material_issue_id)
                ->lockForUpdate()
                ->first();

            abort_unless($issue, 404);

            if ($issue->status !== 'posted') {
                $this->fail(
                    'material_issue',
                    'Only posted issues can be returned.'
                );
            }

            $lines = DB::table('material_return_lines')
                ->where('material_return_id', $document->id)
                ->orderBy('material_issue_line_id')
                ->lockForUpdate()
                ->get();

            if ($lines->isEmpty()) {
                $this->fail('lines', 'Return has no lines.');
            }

            foreach ($lines as $line) {
                $original = DB::table('material_issue_lines')
                    ->where('material_issue_id', $issue->id)
                    ->where('id', $line->material_issue_line_id)
                    ->lockForUpdate()
                    ->first();

                abort_unless($original, 404);

                $quantity = (int) $line->quantity_milli;

                $this->validateQuantity($quantity);

                $remaining = (int) $original->quantity_milli
                    - (int) $original->returned_milli;

                if ($quantity > $remaining) {
                    $this->fail(
                        'quantity_milli',
                        'Return exceeds issued quantity.'
                    );
                }

                if ($line->condition !== 'good') {
                    $this->fail(
                        'condition',
                        'Damaged returns require a separate inspection workflow.'
                    );
                }

                $balance = $this->lockBalance(
                    $organization,
                    (int) $original->stock_balance_id,
                    (int) $issue->warehouse_id
                );

                $this->ensureUntrackedBalance($balance->id);

                $this->stock->adjust(
                    $organization,
                    (int) $balance->id,
                    $quantity,
                    'adv:return:'.$document->id.':'.$line->id,
                    'Material return '.$document->reference,
                    $actor
                );

                DB::table('material_issue_lines')
                    ->where('id', $original->id)
                    ->update([
                        'returned_milli' =>
                            (int) $original->returned_milli + $quantity,
                        'updated_at' => now(),
                    ]);
            }

            DB::table('material_returns')
                ->where('id', $document->id)
                ->update([
                    'status' => 'posted',
                    'returned_at' => now(),
                    'updated_at' => now(),
                ]);

            return $this->lockDocument(
                'material_returns',
                $organization,
                $publicId
            );
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Damaged and Expired Stock
    |--------------------------------------------------------------------------
    */

    public function postWriteOff(
        int $organization,
        string $publicId,
        int $actor
    ): object {
        return DB::transaction(function () use (
            $organization, $publicId, $actor
        ) {
            $document = $this->lockDocument(
                'stock_write_offs',
                $organization,
                $publicId
            );

            if ($document->status === 'posted') {
                return $document;
            }

            $this->requireDraft($document);

            $this->requireDifferentActor(
                (int) $document->created_by,
                $actor
            );

            Validator::make((array) $document, [
                'type' => ['required', 'in:damaged,expired'],
                'quantity_milli' => [
                    'required', 'integer', 'min:1',
                    'max:1000000000000',
                ],
                'reason' => ['required', 'string', 'max:5000'],
            ])->validate();

            $balance = $this->lockBalance(
                $organization,
                (int) $document->stock_balance_id
            );

            $quantity = (int) $document->quantity_milli;

            if ($document->stock_batch_id !== null) {
                $batch = DB::table('stock_batches')
                    ->where('stock_balance_id', $balance->id)
                    ->where('id', $document->stock_batch_id)
                    ->lockForUpdate()
                    ->first();

                abort_unless($batch, 404);

                if ($quantity > (int) $batch->quantity_milli) {
                    $this->fail(
                        'quantity_milli',
                        'Write-off exceeds batch quantity.'
                    );
                }

                if (
                    $document->type === 'expired'
                    && (
                        !$batch->expires_at
                        || $batch->expires_at >= now()->toDateString()
                    )
                ) {
                    $this->fail(
                        'type',
                        'The selected batch has not expired.'
                    );
                }

                $remaining = (int) $batch->quantity_milli - $quantity;

                DB::table('stock_batches')
                    ->where('id', $batch->id)
                    ->update([
                        'quantity_milli' => $remaining,
                        'status' => $remaining === 0
                            ? 'depleted'
                            : $batch->status,
                        'updated_at' => now(),
                    ]);
            } else {
                $this->ensureUntrackedBalance($balance->id);

                if ($document->type === 'expired') {
                    $this->fail(
                        'stock_batch_id',
                        'Expired stock requires an identifiable batch.'
                    );
                }
            }

            $this->stock->adjust(
                $organization,
                (int) $balance->id,
                -$quantity,
                'adv:writeoff:'.$document->id,
                'Stock write-off '.$document->reference,
                $actor
            );

            DB::table('stock_write_offs')
                ->where('id', $document->id)
                ->update([
                    'status' => 'posted',
                    'approved_by' => $actor,
                    'posted_at' => now(),
                    'updated_at' => now(),
                ]);

            return $this->lockDocument(
                'stock_write_offs',
                $organization,
                $publicId
            );
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Stock Reconciliation
    |--------------------------------------------------------------------------
    */

    public function postReconciliation(
        int $organization,
        string $publicId,
        int $actor
    ): object {
        return DB::transaction(function () use (
            $organization, $publicId, $actor
        ) {
            $document = $this->lockDocument(
                'stock_reconciliations',
                $organization,
                $publicId
            );

            if ($document->status === 'posted') {
                return $document;
            }

            $this->requireDraft($document);

            $this->requireDifferentActor(
                (int) $document->created_by,
                $actor
            );

            $lines = DB::table('stock_reconciliation_lines')
                ->where('stock_reconciliation_id', $document->id)
                ->orderBy('stock_balance_id')
                ->lockForUpdate()
                ->get();

            if ($lines->isEmpty()) {
                $this->fail('lines', 'Reconciliation has no lines.');
            }

            foreach ($lines as $line) {
                $balance = $this->lockBalance(
                    $organization,
                    (int) $line->stock_balance_id,
                    (int) $document->warehouse_id
                );

                $this->ensureUntrackedBalance($balance->id);

                $expected = (int) $line->expected_milli;
                $counted = (int) $line->counted_milli;

                if ($counted < 0 || $counted > 1000000000000) {
                    $this->fail(
                        'counted_milli',
                        'Invalid counted quantity.'
                    );
                }

                if ((int) $balance->on_hand_milli !== $expected) {
                    $this->fail(
                        'expected_milli',
                        'Stock changed after counting. Recount required.'
                    );
                }

                $delta = $counted - $expected;

                if ($delta === 0) {
                    continue;
                }

                if (trim((string) $line->reason) === '') {
                    $this->fail(
                        'reason',
                        'A reason is required for stock differences.'
                    );
                }

                $this->stock->adjust(
                    $organization,
                    (int) $balance->id,
                    $delta,
                    'adv:recon:'.$document->id.':'.$line->id,
                    'Stock reconciliation '.$document->reference,
                    $actor
                );
            }

            DB::table('stock_reconciliations')
                ->where('id', $document->id)
                ->update([
                    'status' => 'posted',
                    'approved_by' => $actor,
                    'posted_at' => now(),
                    'updated_at' => now(),
                ]);

            return $this->lockDocument(
                'stock_reconciliations',
                $organization,
                $publicId
            );
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Shared Validation and Locking
    |--------------------------------------------------------------------------
    */

    private function lockDocument(
        string $table,
        int $organization,
        string $publicId
    ): object {
        $document = DB::table($table)
            ->where('organization_id', $organization)
            ->where('public_id', $publicId)
            ->lockForUpdate()
            ->first();

        abort_unless($document, 404);

        return $document;
    }

    private function lockBalance(
        int $organization,
        int $balanceId,
        ?int $warehouseId = null
    ): object {
        $query = DB::table('stock_balances')
            ->where('organization_id', $organization)
            ->where('id', $balanceId);

        if ($warehouseId !== null) {
            $query->where('warehouse_id', $warehouseId);
        }

        $balance = $query->lockForUpdate()->first();

        abort_unless($balance, 404);

        return $balance;
    }

    private function ensureUntrackedBalance(int $balanceId): void
    {
        $tracked = DB::table('stock_batches')
            ->where('stock_balance_id', $balanceId)
            ->where('quantity_milli', '>', 0)
            ->exists();

        if ($tracked) {
            $this->fail(
                'stock_balance_id',
                'Batch allocation is required for tracked stock.'
            );
        }
    }

    private function requireDraft(object $document): void
    {
        if ($document->status !== 'draft') {
            $this->fail(
                'status',
                'Only draft documents can be posted.'
            );
        }
    }

    private function requireDifferentActor(
        int $creator,
        int $approver
    ): void {
        if ($creator === $approver) {
            $this->fail(
                'approval',
                'Self-approval is not allowed.'
            );
        }
    }

    private function validateQuantity(int $quantity): void
    {
        if ($quantity < 1 || $quantity > 1000000000000) {
            $this->fail(
                'quantity_milli',
                'Invalid stock quantity.'
            );
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => [$message],
        ]);
    }
}
