<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryDocumentService
{
    private const DOCUMENTS = [
        'issues' => 'material_issues',
        'returns' => 'material_returns',
        'write-offs' => 'stock_write_offs',
        'reconciliations' => 'stock_reconciliations',
    ];

    public function index(
        int $organization,
        string $resource,
        int $page = 1
    ) {
        return DB::table($this->table($resource))
            ->where('organization_id', $organization)
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'page', $page);
    }

    public function show(
        int $organization,
        string $resource,
        string $publicId
    ): array {
        $document = DB::table($this->table($resource))
            ->where('organization_id', $organization)
            ->where('public_id', $publicId)
            ->first();

        abort_unless($document, 404);

        $lines = match ($resource) {
            'issues' => DB::table('material_issue_lines')
                ->where('material_issue_id', $document->id)
                ->get(),

            'returns' => DB::table('material_return_lines')
                ->where('material_return_id', $document->id)
                ->get(),

            'reconciliations' => DB::table('stock_reconciliation_lines')
                ->where('stock_reconciliation_id', $document->id)
                ->get(),

            default => collect(),
        };

        return [
            'document' => $document,
            'lines' => $lines,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Create Material Issue
    |--------------------------------------------------------------------------
    */

    public function createIssue(
        int $organization,
        int $actor,
        array $input
    ): array {
        $data = Validator::make($input, [
            'warehouse_id' => ['required', 'integer', 'min:1'],
            'request_key' => $this->keyRules(),
            'purpose' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.stock_balance_id' => [
                'required', 'integer', 'min:1', 'distinct',
            ],
            'lines.*.quantity_milli' => $this->quantityRules(),
            'lines.*.notes' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        return DB::transaction(function () use (
            $organization, $actor, $data
        ) {
            $this->lockOrganization($organization);

            $this->ensureNewKey(
                'material_issues',
                $organization,
                $data['request_key']
            );

            $this->warehouse(
                $organization,
                (int) $data['warehouse_id']
            );

            $publicId = (string) Str::ulid();

            $id = DB::table('material_issues')->insertGetId([
                'public_id' => $publicId,
                'organization_id' => $organization,
                'warehouse_id' => $data['warehouse_id'],
                'issued_by' => $actor,
                'reference' => 'MI-'.$publicId,
                'request_key' => $data['request_key'],
                'status' => 'draft',
                'purpose' => $data['purpose'],
                'notes' => $data['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($data['lines'] as $line) {
                $this->balance(
                    $organization,
                    (int) $line['stock_balance_id'],
                    (int) $data['warehouse_id']
                );

                DB::table('material_issue_lines')->insert([
                    'material_issue_id' => $id,
                    'stock_balance_id' => $line['stock_balance_id'],
                    'quantity_milli' => $line['quantity_milli'],
                    'returned_milli' => 0,
                    'notes' => $line['notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $this->show(
                $organization, 'issues', $publicId
            );
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Material Return
    |--------------------------------------------------------------------------
    */

    public function createReturn(
        int $organization,
        int $actor,
        array $input
    ): array {
        $data = Validator::make($input, [
            'material_issue_public_id' => ['required', 'ulid'],
            'request_key' => $this->keyRules(),
            'notes' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.material_issue_line_id' => [
                'required', 'integer', 'min:1', 'distinct',
            ],
            'lines.*.quantity_milli' => $this->quantityRules(),
            'lines.*.condition' => ['required', 'in:good'],
            'lines.*.notes' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        return DB::transaction(function () use (
            $organization, $actor, $data
        ) {
            $this->lockOrganization($organization);

            $this->ensureNewKey(
                'material_returns',
                $organization,
                $data['request_key']
            );

            $issue = DB::table('material_issues')
                ->where('organization_id', $organization)
                ->where('public_id', $data['material_issue_public_id'])
                ->lockForUpdate()
                ->first();

            abort_unless($issue, 404);

            if ($issue->status !== 'posted') {
                $this->fail(
                    'material_issue',
                    'Only posted issues can be returned.'
                );
            }

            $publicId = (string) Str::ulid();

            $id = DB::table('material_returns')->insertGetId([
                'public_id' => $publicId,
                'organization_id' => $organization,
                'material_issue_id' => $issue->id,
                'returned_by' => $actor,
                'reference' => 'MR-'.$publicId,
                'request_key' => $data['request_key'],
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($data['lines'] as $line) {
                $original = DB::table('material_issue_lines')
                    ->where('material_issue_id', $issue->id)
                    ->where('id', $line['material_issue_line_id'])
                    ->lockForUpdate()
                    ->first();

                abort_unless($original, 404);

                $remaining = (int) $original->quantity_milli
                    - (int) $original->returned_milli;

                if ((int) $line['quantity_milli'] > $remaining) {
                    $this->fail(
                        'quantity_milli',
                        'Return exceeds remaining quantity.'
                    );
                }

                DB::table('material_return_lines')->insert([
                    'material_return_id' => $id,
                    'material_issue_line_id' => $original->id,
                    'quantity_milli' => $line['quantity_milli'],
                    'condition' => $line['condition'],
                    'notes' => $line['notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $this->show(
                $organization, 'returns', $publicId
            );
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Damaged or Expired Stock Document
    |--------------------------------------------------------------------------
    */

    public function createWriteOff(
        int $organization,
        int $actor,
        array $input
    ): array {
        $data = Validator::make($input, [
            'stock_balance_id' => ['required', 'integer', 'min:1'],
            'stock_batch_id' => [
                'nullable', 'integer', 'min:1',
                'required_if:type,expired',
            ],
            'request_key' => $this->keyRules(),
            'type' => ['required', 'in:damaged,expired'],
            'quantity_milli' => $this->quantityRules(),
            'reason' => ['required', 'string', 'max:5000'],
        ])->validate();

        return DB::transaction(function () use (
            $organization, $actor, $data
        ) {
            $this->lockOrganization($organization);

            $this->ensureNewKey(
                'stock_write_offs',
                $organization,
                $data['request_key']
            );

            $balance = $this->balance(
                $organization,
                (int) $data['stock_balance_id']
            );

            if (!empty($data['stock_batch_id'])) {
                $batch = DB::table('stock_batches')
                    ->where('stock_balance_id', $balance->id)
                    ->where('id', $data['stock_batch_id'])
                    ->first();

                abort_unless($batch, 404);
            }

            $publicId = (string) Str::ulid();

            DB::table('stock_write_offs')->insert([
                'public_id' => $publicId,
                'organization_id' => $organization,
                'stock_balance_id' => $balance->id,
                'stock_batch_id' => $data['stock_batch_id'] ?? null,
                'created_by' => $actor,
                'reference' => 'WO-'.$publicId,
                'request_key' => $data['request_key'],
                'type' => $data['type'],
                'quantity_milli' => $data['quantity_milli'],
                'reason' => $data['reason'],
                'status' => 'draft',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $this->show(
                $organization, 'write-offs', $publicId
            );
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Stock Reconciliation
    |--------------------------------------------------------------------------
    */

    public function createReconciliation(
        int $organization,
        int $actor,
        array $input
    ): array {
        $data = Validator::make($input, [
            'warehouse_id' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.stock_balance_id' => [
                'required', 'integer', 'min:1', 'distinct',
            ],
            'lines.*.counted_milli' => [
                'required', 'integer', 'min:0',
                'max:1000000000000',
            ],
            'lines.*.reason' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        return DB::transaction(function () use (
            $organization, $actor, $data
        ) {
            $this->lockOrganization($organization);

            $this->warehouse(
                $organization,
                (int) $data['warehouse_id']
            );

            $publicId = (string) Str::ulid();

            $id = DB::table('stock_reconciliations')->insertGetId([
                'public_id' => $publicId,
                'organization_id' => $organization,
                'warehouse_id' => $data['warehouse_id'],
                'created_by' => $actor,
                'reference' => 'SR-'.$publicId,
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'counted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $lines = collect($data['lines'])
                ->sortBy('stock_balance_id');

            foreach ($lines as $line) {
                $balance = $this->balance(
                    $organization,
                    (int) $line['stock_balance_id'],
                    (int) $data['warehouse_id'],
                    true
                );

                if (
                    (int) $line['counted_milli']
                        !== (int) $balance->on_hand_milli
                    && trim((string) ($line['reason'] ?? '')) === ''
                ) {
                    $this->fail(
                        'reason',
                        'A reason is required for stock differences.'
                    );
                }

                DB::table('stock_reconciliation_lines')->insert([
                    'stock_reconciliation_id' => $id,
                    'stock_balance_id' => $balance->id,
                    'expected_milli' => $balance->on_hand_milli,
                    'counted_milli' => $line['counted_milli'],
                    'reason' => $line['reason'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $this->show(
                $organization, 'reconciliations', $publicId
            );
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Cancel Draft Documents
    |--------------------------------------------------------------------------
    */

    public function cancel(
        int $organization,
        string $resource,
        string $publicId,
        int $actor
    ): array {
        return DB::transaction(function () use (
            $organization, $resource, $publicId, $actor
        ) {
            $table = $this->table($resource);

            $document = DB::table($table)
                ->where('organization_id', $organization)
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            abort_unless($document, 404);

            $creator = match ($resource) {
                'issues' => $document->issued_by,
                'returns' => $document->returned_by,
                default => $document->created_by,
            };

            abort_unless((int) $creator === $actor, 403);

            if ($document->status === 'cancelled') {
                return $this->show(
                    $organization, $resource, $publicId
                );
            }

            if ($document->status !== 'draft') {
                $this->fail(
                    'status',
                    'Only draft documents can be cancelled.'
                );
            }

            DB::table($table)
                ->where('id', $document->id)
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => now(),
                ]);

            return $this->show(
                $organization, $resource, $publicId
            );
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Shared Helpers
    |--------------------------------------------------------------------------
    */

    private function table(string $resource): string
    {
        abort_unless(isset(self::DOCUMENTS[$resource]), 404);

        return self::DOCUMENTS[$resource];
    }

    private function lockOrganization(int $organization): void
    {
        $record = DB::table('organizations')
            ->where('id', $organization)
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->first();

        abort_unless($record, 404);
    }

    private function warehouse(
        int $organization,
        int $warehouse
    ): object {
        $record = DB::table('warehouses')
            ->where('organization_id', $organization)
            ->where('id', $warehouse)
            ->where('is_active', true)
            ->first();

        abort_unless($record, 404);

        return $record;
    }

    private function balance(
        int $organization,
        int $balance,
        ?int $warehouse = null,
        bool $lock = false
    ): object {
        $query = DB::table('stock_balances')
            ->where('organization_id', $organization)
            ->where('id', $balance);

        if ($warehouse !== null) {
            $query->where('warehouse_id', $warehouse);
        }

        if ($lock) {
            $query->lockForUpdate();
        }

        $record = $query->first();

        abort_unless($record, 404);

        return $record;
    }

    private function ensureNewKey(
        string $table,
        int $organization,
        string $key
    ): void {
        $existing = DB::table($table)
            ->where('organization_id', $organization)
            ->where('request_key', $key)
            ->first();

        if ($existing) {
            $this->fail(
                'request_key',
                'Document already exists: '.$existing->public_id
            );
        }
    }

    private function keyRules(): array
    {
        return [
            'required',
            'string',
            'max:80',
            'regex:/\A[a-z0-9][a-z0-9_-]{0,79}\z/',
        ];
    }

    private function quantityRules(): array
    {
        return [
            'required',
            'integer',
            'min:1',
            'max:1000000000000',
        ];
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => [$message],
        ]);
    }
}
