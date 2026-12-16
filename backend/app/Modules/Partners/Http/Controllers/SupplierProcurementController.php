<?php

namespace App\Modules\Partners\Http\Controllers;

use App\Modules\Partners\Services\SupplierWorkspaceService;
use App\Modules\Procurement\Services\SupplierPurchaseOrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Modules\Procurement\Services\SupplierOrderResponseService;
use Illuminate\Support\Facades\DB;

final class SupplierProcurementController
{
    public function __construct(
        private readonly SupplierWorkspaceService $workspace,
        private readonly SupplierPurchaseOrderService $orders
    ) {}

    private function supplierId(Request $request): int
    {
        return $this->workspace->resolve(
            $request->user(),
            (string) $request->header('X-Supplier-Workspace')
        )->id;
    }

    public function index(Request $request)
    {
        $supplierId = $this->supplierId($request);

        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);

        return response()->json(
            $this->orders->index(
                $supplierId,
                trim($data['search'] ?? ''),
                $data['page'] ?? 1
            )
        );
    }

    public function show(Request $request, string $publicId)
    {
        return response()->json([
            'data' => $this->orders->show(
                $this->supplierId($request),
                $publicId
            ),
        ]);
    }

    public function responseState(
        Request $request,
        string $publicId
    ) {
        return response()->json([
            'data' => app(
                SupplierOrderResponseService::class
            )->state(
                $this->supplierId($request),
                $publicId
            ),
        ]);
    }

    public function respond(
        Request $request,
        string $publicId
    ) {
        $supplierId = $this->supplierId($request);

        $data = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'accepted',
                    'declined',
                    'preparing',
                    'dispatched',
                ]),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'tracking_reference' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        return response()->json([
            'data' => app(
                SupplierOrderResponseService::class
            )->respond(
                $supplierId,
                $request->user()->id,
                $publicId,
                $data
            ),
        ]);
    }

    public function qualityClaims(
        Request $request,
        string $publicId,
        \App\Modules\Procurement\Services\ProcurementQualityClaimService $service
    ) {
        $data = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
        ]);

        return response()->json([
            'data' => $service->supplierClaims(
                $this->supplierId($request),
                $publicId,
                (int) ($data['page'] ?? 1)
            ),
        ]);
    }

    public function respondToClaim(
        Request $request,
        string $publicId,
        string $claim,
        \App\Modules\Procurement\Services\ProcurementQualityClaimService $service
    ) {
        return response()->json([
            'data' => $service->respond(
                $this->supplierId($request),
                (int) $request->user()->id,
                $publicId,
                $claim,
                $request->all()
            ),
        ]);
    }

    public function catalog(Request $request)
    {
        $this->supplierId($request);

        $data = $request->validate([
            'search' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $term = '%'.trim($data['search']).'%';

        return response()->json([
            'data' => DB::table('product_variants')
                ->where('is_active', true)
                ->where(function ($query) use ($term) {
                    $query->where('sku', 'like', $term)
                        ->orWhere('name_ar', 'like', $term)
                        ->orWhere('name_en', 'like', $term);
                })
                ->orderBy('id')
                ->limit(30)
                ->get([
                    'id',
                    'sku',
                    'name_ar',
                    'name_en',
                ]),
        ]);
    }
}