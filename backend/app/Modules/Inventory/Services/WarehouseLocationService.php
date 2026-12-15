<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WarehouseLocationService
{
    public function warehouses(int $organization)
    {
        return DB::table('warehouses')
            ->where('organization_id', $organization)
            ->orderBy('name_en')
            ->paginate(50);
    }

    public function index(
        int $organization,
        int $warehouse
    ) {
        $this->warehouse($organization, $warehouse);

        return DB::table('warehouse_locations')
            ->where('warehouse_id', $warehouse)
            ->orderBy('code')
            ->paginate(50);
    }

    public function create(
        int $organization,
        int $warehouse,
        array $input
    ): object {
        $data = $this->validate($input);

        return DB::transaction(function () use (
            $organization, $warehouse, $data
        ) {
            $this->warehouse(
                $organization, $warehouse, true
            );

            $this->uniqueCode(
                $warehouse, $data['code']
            );

            $id = DB::table('warehouse_locations')
                ->insertGetId([
                    ...$data,
                    'public_id' => (string) Str::ulid(),
                    'warehouse_id' => $warehouse,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            return DB::table('warehouse_locations')
                ->where('id', $id)
                ->first();
        }, 3);
    }

    public function update(
        int $organization,
        int $warehouse,
        string $publicId,
        array $input
    ): object {
        $data = $this->validate($input);

        return DB::transaction(function () use (
            $organization, $warehouse, $publicId, $data
        ) {
            $this->warehouse(
                $organization, $warehouse, true
            );

            $location = DB::table('warehouse_locations')
                ->where('warehouse_id', $warehouse)
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            abort_unless($location, 404);

            $this->uniqueCode(
                $warehouse,
                $data['code'],
                (int) $location->id
            );

            DB::table('warehouse_locations')
                ->where('id', $location->id)
                ->update([
                    ...$data,
                    'updated_at' => now(),
                ]);

            return DB::table('warehouse_locations')
                ->where('id', $location->id)
                ->first();
        }, 3);
    }

    public function setActive(
        int $organization,
        int $warehouse,
        string $publicId,
        bool $active
    ): object {
        return DB::transaction(function () use (
            $organization, $warehouse, $publicId, $active
        ) {
            $this->warehouse(
                $organization, $warehouse, true
            );

            $location = DB::table('warehouse_locations')
                ->where('warehouse_id', $warehouse)
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            abort_unless($location, 404);

            DB::table('warehouse_locations')
                ->where('id', $location->id)
                ->update([
                    'is_active' => $active,
                    'updated_at' => now(),
                ]);

            return DB::table('warehouse_locations')
                ->where('id', $location->id)
                ->first();
        }, 3);
    }

    public function batches(
        int $organization,
        array $input
    ) {
        $data = Validator::make($input, [
            'warehouse_id' => ['nullable', 'integer', 'min:1'],
            'stock_balance_id' => ['nullable', 'integer', 'min:1'],
            'expiry' => ['nullable', 'in:expired,expiring,valid'],
        ])->validate();

        $query = DB::table('stock_batches as batch')
            ->join(
                'stock_balances as balance',
                'balance.id',
                '=',
                'batch.stock_balance_id'
            )
            ->where('balance.organization_id', $organization)
            ->select([
                'batch.*',
                'balance.warehouse_id',
                'balance.inventory_item_id',
            ]);

        if (!empty($data['warehouse_id'])) {
            $query->where(
                'balance.warehouse_id',
                $data['warehouse_id']
            );
        }

        if (!empty($data['stock_balance_id'])) {
            $query->where(
                'batch.stock_balance_id',
                $data['stock_balance_id']
            );
        }

        $today = now()->toDateString();

        switch ($data['expiry'] ?? null) {
            case 'expired':
                $query->where('batch.expires_at', '<', $today);
                break;

            case 'expiring':
                $query->whereBetween('batch.expires_at', [
                    $today,
                    now()->addDays(30)->toDateString(),
                ]);
                break;

            case 'valid':
                $query->where(function ($query) use ($today) {
                    $query->whereNull('batch.expires_at')
                        ->orWhere('batch.expires_at', '>=', $today);
                });
                break;
        }

        return $query
            ->orderByDesc('batch.id')
            ->paginate(50);
    }

    private function validate(array $input): array
    {
        return Validator::make($input, [
            'code' => [
                'required', 'string', 'max:50',
                'regex:/\A[a-zA-Z0-9_-]+\z/',
            ],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'zone' => ['nullable', 'string', 'max:50'],
            'aisle' => ['nullable', 'string', 'max:50'],
            'rack' => ['nullable', 'string', 'max:50'],
            'shelf' => ['nullable', 'string', 'max:50'],
        ])->validate();
    }

    private function warehouse(
        int $organization,
        int $warehouse,
        bool $lock = false
    ): object {
        $query = DB::table('warehouses')
            ->where('organization_id', $organization)
            ->where('id', $warehouse);

        if ($lock) {
            $query->lockForUpdate();
        }

        $record = $query->first();

        abort_unless($record, 404);

        return $record;
    }

    private function uniqueCode(
        int $warehouse,
        string $code,
        ?int $except = null
    ): void {
        $query = DB::table('warehouse_locations')
            ->where('warehouse_id', $warehouse)
            ->where('code', $code);

        if ($except !== null) {
            $query->where('id', '!=', $except);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'code' => ['Location code already exists.'],
            ]);
        }
    }
}
