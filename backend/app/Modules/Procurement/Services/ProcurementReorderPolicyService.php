<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ProcurementReorderPolicyService
{
    private function query(int $organization)
    {
        return DB::table('procurement_reorder_policies as p')
            ->join('warehouses as w', 'w.id', '=', 'p.warehouse_id')
            ->join('product_variants as v', 'v.id', '=', 'p.product_variant_id')
            ->join('units as u', 'u.id', '=', 'v.unit_id')
            ->where('p.organization_id', $organization)
            ->where('w.organization_id', $organization)
            ->select([
                'p.*',
                'w.code as warehouse_code',
                'w.name_ar as warehouse_name_ar',
                'w.name_en as warehouse_name_en',
                'v.sku',
                'v.name_ar as variant_name_ar',
                'v.name_en as variant_name_en',
                'u.symbol as unit',
            ]);
    }

    public function index(int $organization, int $page)
    {
        return $this->query($organization)
            ->orderByDesc('p.is_active')
            ->orderByDesc('p.id')
            ->paginate(20, ['*'], 'page', $page);
    }

    public function save(int $organization, int $actor, array $fields): object
    {
        $data = Validator::make($fields, [
            'warehouse_id' => ['required', 'integer', 'min:1'],
            'product_variant_id' => ['required', 'integer', 'min:1'],
            'trigger_milli' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'target_milli' => ['required', 'integer', 'min:1', 'max:1000000000', 'gt:trigger_milli'],
            'is_active' => ['required', 'boolean'],
            'expected_version' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return DB::transaction(function () use ($organization, $actor, $data) {
            abort_unless(
                DB::table('organizations')
                    ->where('id', $organization)
                    ->whereNull('deleted_at')
                    ->lockForUpdate()->first(),
                404
            );

            $warehouse = DB::table('warehouses')
                ->where('organization_id', $organization)
                ->where('id', $data['warehouse_id'])
                ->first();

            $variant = DB::table('product_variants')
                ->where('id', $data['product_variant_id'])
                ->first();

            abort_unless($warehouse && $variant, 404);

            $active = (bool) $data['is_active'];

            if ($active && (!$warehouse->is_active || !$variant->is_active)) {
                throw ValidationException::withMessages([
                    'policy' => 'Warehouse and variant must be active.',
                ]);
            }

            if ($active && DB::table('inventory_items')
                ->where('organization_id', $organization)
                ->where('product_variant_id', $variant->id)
                ->where('is_active', false)
                ->exists()) {
                throw ValidationException::withMessages([
                    'policy' => 'Inventory item is inactive.',
                ]);
            }

            $scope = [
                'organization_id' => $organization,
                'warehouse_id' => $warehouse->id,
                'product_variant_id' => $variant->id,
            ];

            $existing = DB::table('procurement_reorder_policies')
                ->where($scope)->lockForUpdate()->first();

            $expected = isset($data['expected_version'])
                ? (int) $data['expected_version']
                : null;

            if (
                ($existing && $expected !== (int) $existing->version) ||
                (!$existing && ($expected !== null || !$active))
            ) {
                throw ValidationException::withMessages([
                    'policy' => 'Policy changed or already exists. Reload the saved policy before updating.',
                ]);
            }

            $values = [
                'trigger_milli' => (int) $data['trigger_milli'],
                'target_milli' => (int) $data['target_milli'],
                'is_active' => $active,
                'updated_by' => $actor,
                'updated_at' => now(),
            ];

            if ($existing) {
                DB::table('procurement_reorder_policies')
                    ->where('id', $existing->id)
                    ->update([
                        ...$values,
                        'version' => (int) $existing->version + 1,
                    ]);

                $id = $existing->id;
            } else {
                $id = DB::table('procurement_reorder_policies')
                    ->insertGetId([
                        ...$scope,
                        ...$values,
                        'public_id' => (string) Str::ulid(),
                        'created_by' => $actor,
                        'created_at' => now(),
                        'version' => 1,
                    ]);
            }

            return $this->query($organization)
                ->where('p.id', $id)->first();
        }, 3);
    }
}
