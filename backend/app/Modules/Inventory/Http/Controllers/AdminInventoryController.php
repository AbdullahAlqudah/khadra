<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Services\StockService;
use App\Modules\Organizations\Models\Organization;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminInventoryController
{
    public function index(Request $request, Organization $organization)
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:10000']]);
        $balances = DB::table('stock_balances as b')
            ->join('warehouses as w', 'w.id', '=', 'b.warehouse_id')
            ->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->join('product_variants as v', 'v.id', '=', 'i.product_variant_id')
            ->where('b.organization_id', $organization->id)->orderBy('b.id')
            ->paginate(30, [
                'b.id', 'w.public_id as warehouse_public_id', 'w.code as warehouse_code',
                'i.public_id as item_public_id', 'v.public_id as variant_public_id', 'v.sku',
                'b.on_hand_milli', 'b.reserved_milli',
            ]);

        return ApiResponse::success($balances->items(), meta: [
            'current_page' => $balances->currentPage(), 'last_page' => $balances->lastPage(), 'total' => $balances->total(),
        ]);
    }

    public function storeWarehouse(Request $request, Organization $organization)
    {
        $data = $request->validate([
            'code' => ['required', 'alpha_dash:ascii', 'max:50'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
        ]);
        $publicId = (string) Str::ulid();
        try {
            DB::table('warehouses')->insert([
                ...$data, 'code' => strtoupper($data['code']), 'organization_id' => $organization->id,
                'public_id' => $publicId, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'This organization already has a warehouse with that code.']);
        }

        return ApiResponse::success(['public_id' => $publicId], status: 201);
    }

    public function storeBalance(Request $request, Organization $organization)
    {
        $data = $request->validate([
            'warehouse_public_id' => ['required', 'ulid'],
            'variant_public_id' => ['required', 'ulid'],
        ]);
        $balance = DB::transaction(function () use ($data, $organization) {
            $warehouse = DB::table('warehouses')->where('organization_id', $organization->id)
                ->where('public_id', $data['warehouse_public_id'])->where('is_active', true)->value('id');
            $variant = DB::table('product_variants')->where('public_id', $data['variant_public_id'])
                ->where('is_active', true)->value('id');
            abort_unless($warehouse !== null && $variant !== null, 404);

            DB::table('inventory_items')->upsert([[
                'organization_id' => $organization->id, 'product_variant_id' => $variant,
                'public_id' => (string) Str::ulid(), 'created_at' => now(), 'updated_at' => now(),
            ]], ['organization_id', 'product_variant_id'], ['organization_id']);
            $item = DB::table('inventory_items')->where('organization_id', $organization->id)
                ->where('product_variant_id', $variant)->lockForUpdate()->first();
            if (!$item->is_active) {
                throw ValidationException::withMessages(['variant_public_id' => 'This inventory item is inactive.']);
            }
            $key = ['warehouse_id' => $warehouse, 'inventory_item_id' => $item->id];
            DB::table('stock_balances')->upsert([[
                ...$key, 'organization_id' => $organization->id, 'created_at' => now(), 'updated_at' => now(),
            ]], ['warehouse_id', 'inventory_item_id'], ['organization_id']);

            return DB::table('stock_balances')->where($key)->lockForUpdate()->first(['id', 'on_hand_milli', 'reserved_milli']);
        }, 3);

        return ApiResponse::success($balance);
    }

    public function adjust(Request $request, Organization $organization, int $balance, StockService $stock)
    {
        $data = $request->validate([
            'delta_milli' => ['required', 'integer'],
            'request_key' => ['required', 'string', 'max:80'],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        DB::transaction(function () use (
            $organization, $balance, $data, $request, $stock
        ) {
            $record = DB::table('stock_balances')
                ->where('organization_id', $organization->id)
                ->where('id', $balance)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            if (DB::table('stock_batches')
                ->where('stock_balance_id', $balance)
                ->where('quantity_milli', '>', 0)
                ->exists()) {
                throw ValidationException::withMessages([
                    'delta_milli' =>
                        'Use a batch-aware inventory document for tracked stock.',
                ]);
            }

            foreach (['transfer:', 'adv:', 'purchase-receipt:'] as $prefix) {
                if (str_starts_with($data['request_key'], $prefix)) {
                    throw ValidationException::withMessages([
                        'request_key' => 'Reserved request key prefix.',
                    ]);
                }
            }

            $stock->adjust(
                $organization->id,
                $balance,
                (int) $data['delta_milli'],
                $data['request_key'],
                $data['reason'],
                $request->user()->id
            );
        }, 3);

        return ApiResponse::success();
    }
}
