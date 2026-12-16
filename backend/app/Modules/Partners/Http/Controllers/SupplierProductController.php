<?php

namespace App\Modules\Partners\Http\Controllers;

use App\Modules\Partners\Models\SupplierProduct;
use App\Modules\Partners\Models\SupplierQuantityMovement;
use App\Modules\Partners\Services\SupplierQuantityService;
use App\Modules\Partners\Services\SupplierProductLifecycle;
use Illuminate\Validation\ValidationException;
use App\Modules\Partners\Services\SupplierWorkspaceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SupplierProductController
{
    public function __construct(
        private readonly SupplierWorkspaceService $workspace
    ) {}

    private function profile(Request $request)
    {
        return $this->workspace->resolve(
            $request->user(),
            (string) $request->header('X-Supplier-Workspace')
        );
    }

    private function query(Request $request)
    {
        return SupplierProduct::query()
            ->with('currencyCode:id,code')
            ->where(
                'supplier_profile_id',
                $this->profile($request)->id
            );
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([
                'draft', 'active', 'archived',
            ])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = $this->query($request);

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('sku', 'like', "%{$search}%")
                    ->orWhere('name_ar', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return response()->json(
            $query->latest('id')
                ->paginate($filters['per_page'] ?? 20)
        );
    }

    public function references(Request $request)
    {
        $this->profile($request);

        return response()->json([
            'data' => DB::table('currencies')
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name_ar', 'name_en']),
        ]);
    }

    public function show(Request $request, string $publicId)
    {
        return response()->json([
            'data' => $this->query($request)
                ->where('public_id', $publicId)
                ->firstOrFail(),
        ]);
    }

    private function validated(
        Request $request,
        int $profileId,
        ?SupplierProduct $product = null
    ): array {
        $sku = Rule::unique('supplier_products', 'sku')
            ->where('supplier_profile_id', $profileId);

        if ($product) {
            $sku->ignore($product->id);
        }

        return $request->validate([
            'product_variant_id' => [
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')
                    ->where('is_active', true),
            ],
            'sku' => [
                'required', 'string', 'max:80', $sku,
            ],
            'name_ar' => ['required', 'string', 'max:200'],
            'name_en' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:3000'],
            'unit' => ['required', 'string', 'max:40'],
            'currency_id' => [
                'required',
                'integer',
                Rule::exists('currencies', 'id')
                    ->where('is_active', true),
            ],
            'unit_price' => [
                'required', 'numeric', 'decimal:0,6',
                'min:0.000001', 'max:999999999',
            ],
            'available_quantity' => [
                'required', 'numeric', 'decimal:0,3',
                'min:0', 'max:999999999',
            ],
            'minimum_order_quantity' => [
                'required', 'numeric', 'decimal:0,3',
                'min:0.001', 'max:999999999',
            ],
            'lead_time_days' => [
                'required', 'integer', 'min:0', 'max:365',
            ],
            'status' => [
                'required', Rule::in(['draft', 'active', 'archived']),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $profile = $this->profile($request);

        $product = DB::transaction(function () use ($request, $profile) {
            DB::table('supplier_profiles')
                ->where('id', $profile->id)
                ->lockForUpdate()
                ->first();

            $data = $this->validated($request, $profile->id);

            $product = SupplierProduct::create([
                ...$data,
                'public_id' => (string) Str::ulid(),
                'supplier_profile_id' => $profile->id,
            ]);

            app(SupplierQuantityService::class)->record(
                $product,
                '0.000',
                $request->user()->id,
                true
            );

            return $product;
        });

        return response()->json(['data' => $product], 201);
    }

    public function update(Request $request, string $publicId)
    {
        $profile = $this->profile($request);

        $product = DB::transaction(function () use (
            $request, $profile, $publicId
        ) {
            DB::table('supplier_profiles')
                ->where('id', $profile->id)
                ->lockForUpdate()
                ->first();

            $product = SupplierProduct::query()
                ->where('supplier_profile_id', $profile->id)
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!SupplierProductLifecycle::canEdit($product->status)) {
                throw ValidationException::withMessages([
                    'status' => 'Archived products cannot be edited.',
                ]);
            }

            $data = $this->validated(
                $request,
                $profile->id,
                $product
            );

            if (!SupplierProductLifecycle::canTransition(
                $product->status,
                $data['status']
            )) {
                throw ValidationException::withMessages([
                    'status' => 'Invalid product status transition.',
                ]);
            }

            $previousQuantity = (string) $product->available_quantity;

            if ($data['unit'] !== $product->unit) {
                throw ValidationException::withMessages([
                    'unit' => 'Supply unit cannot be changed after creation.',
                ]);
            }

            app(\App\Modules\Partners\Services\SupplierReservedStockGuard::class)
                ->validate($product, $data);

            $product->update($data);

            app(SupplierQuantityService::class)->record(
                $product,
                $previousQuantity,
                $request->user()->id
            );

            return $product->fresh();
        });

        return response()->json(['data' => $product]);
    }

    public function archive(Request $request, string $publicId)
    {
        $profile = $this->profile($request);

        $product = DB::transaction(function () use ($profile, $publicId) {
            DB::table('supplier_profiles')
                ->where('id', $profile->id)
                ->lockForUpdate()
                ->first();

            $product = SupplierProduct::query()
                ->where('supplier_profile_id', $profile->id)
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($product->status === 'archived') {
                return $product;
            }

            abort_unless(
                SupplierProductLifecycle::canTransition(
                    $product->status,
                    'archived'
                ),
                409,
                'Invalid product status transition.'
            );

            app(\App\Modules\Partners\Services\SupplierReservedStockGuard::class)
                ->validate($product, ['status' => 'archived']);

            $product->update(['status' => 'archived']);

            return $product;
        });

        return response()->json(['data' => $product]);
    }

    public function movements(Request $request, string $publicId)
    {
        $product = $this->query($request)
            ->where('public_id', $publicId)
            ->firstOrFail();

        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return response()->json(
            SupplierQuantityMovement::query()
                ->where('supplier_product_id', $product->id)
                ->orderByDesc('id')
                ->paginate($filters['per_page'] ?? 20)
        );
    }

    public function purchaseOrders(Request $request)
    {
        $profile = $this->profile($request);

        return response()->json(
            DB::table('purchase_orders as orders')
                ->join(
                    'currencies',
                    'currencies.id',
                    '=',
                    'orders.currency_id'
                )
                ->where('orders.supplier_profile_id', $profile->id)
                ->where('orders.status', '!=', 'draft')
                ->orderByDesc('orders.id')
                ->select([
                    'orders.public_id',
                    'orders.reference',
                    'orders.status',
                    'orders.grand_total',
                    'orders.created_at',
                    'currencies.code as currency',
                ])
                ->paginate(20)
        );
    }
}