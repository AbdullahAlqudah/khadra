<?php

namespace App\Modules\Procurement\Http\Controllers;

use App\Modules\Procurement\Services\PurchaseRequestService;
use App\Modules\Procurement\Services\PurchaseOrderService;
use App\Modules\Procurement\Services\GoodsReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminProcurementController
{
    public function __construct(
        private PurchaseRequestService $requests,
        private PurchaseOrderService $orders,
        private GoodsReceiptService $receipts
    ) {}

    public function requests(
        Request $request,
        string $organization
    ): JsonResponse {
        return response()->json([
            'data' => $this->requests->index(
                $this->organizationId($organization),
                $this->page($request)
            ),
        ]);
    }

    public function options(Request $request, string $organization): JsonResponse
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return response()->json(['data' => $this->orders->options(
            $this->organizationId($organization), $data['search'] ?? ''
        )]);
    }

    public function supplierProductOptions(Request $request, string $organization): JsonResponse
    {
        $data = $request->validate([
            'purchase_request_public_id' => ['required', 'ulid'],
            'supplier_profile_id' => ['required', 'integer', 'min:1'],
            'currency_id' => ['required', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        return response()->json(['data' => $this->orders->supplierProductOptions(
            $this->organizationId($organization),
            $data['purchase_request_public_id'],
            (int) $data['supplier_profile_id'],
            (int) $data['currency_id'],
            trim($data['search'] ?? '')
        )]);
    }

    public function showRequest(
        string $organization,
        string $purchaseRequest
    ): JsonResponse {
        return response()->json([
            'data' => $this->requests->show(
                $this->organizationId($organization),
                $purchaseRequest
            ),
        ]);
    }

    public function createRequest(
        Request $request,
        string $organization
    ): JsonResponse {
        return response()->json([
            'data' => $this->requests->create(
                $this->organizationId($organization),
                (int) $request->user()->id,
                $request->all()
            ),
        ], 201);
    }

    public function submitRequest(
        Request $request,
        string $organization,
        string $purchaseRequest
    ): JsonResponse {
        return response()->json([
            'data' => $this->requests->submit(
                $this->organizationId($organization),
                $purchaseRequest,
                (int) $request->user()->id
            ),
        ]);
    }

    public function decideRequest(
        Request $request,
        string $organization,
        string $purchaseRequest
    ): JsonResponse {
        $data = $request->validate([
            'decision' => [
                'required', 'in:approved,rejected',
            ],
            'reason' => [
                'nullable', 'string', 'max:2000',
                'required_if:decision,rejected',
            ],
        ]);

        return response()->json([
            'data' => $this->requests->decide(
                $this->organizationId($organization),
                $purchaseRequest,
                (int) $request->user()->id,
                $data['decision'],
                $data['reason'] ?? null
            ),
        ]);
    }

    public function cancelRequest(
        Request $request,
        string $organization,
        string $purchaseRequest
    ): JsonResponse {
        return response()->json([
            'data' => $this->requests->cancel(
                $this->organizationId($organization),
                $purchaseRequest,
                (int) $request->user()->id
            ),
        ]);
    }

    public function orders(
        Request $request,
        string $organization
    ): JsonResponse {
        return response()->json([
            'data' => $this->orders->index(
                $this->organizationId($organization),
                $this->page($request)
            ),
        ]);
    }

    public function showOrder(
        string $organization,
        string $purchaseOrder
    ): JsonResponse {
        return response()->json([
            'data' => $this->orders->show(
                $this->organizationId($organization),
                $purchaseOrder
            ),
        ]);
    }

    public function createOrder(
        Request $request,
        string $organization
    ): JsonResponse {
        return response()->json([
            'data' => $this->orders->create(
                $this->organizationId($organization),
                (int) $request->user()->id,
                $request->all()
            ),
        ], 201);
    }

    public function issueOrder(
        string $organization,
        string $purchaseOrder
    ): JsonResponse {
        return response()->json([
            'data' => $this->orders->issue(
                $this->organizationId($organization),
                $purchaseOrder
            ),
        ]);
    }

    public function cancelOrder(
        string $organization,
        string $purchaseOrder
    ): JsonResponse {
        return response()->json([
            'data' => $this->orders->cancel(
                $this->organizationId($organization),
                $purchaseOrder
            ),
        ]);
    }

    public function receipts(
        Request $request,
        string $organization
    ): JsonResponse {
        return response()->json([
            'data' => $this->receipts->index(
                $this->organizationId($organization),
                $this->page($request)
            ),
        ]);
    }

    public function showReceipt(
        string $organization,
        string $goodsReceipt
    ): JsonResponse {
        return response()->json([
            'data' => $this->receipts->show(
                $this->organizationId($organization),
                $goodsReceipt
            ),
        ]);
    }

    public function receive(
        Request $request,
        string $organization
    ): JsonResponse {
        return response()->json([
            'data' => $this->receipts->receive(
                $this->organizationId($organization),
                (int) $request->user()->id,
                $request->all()
            ),
        ], 201);
    }

    private function organizationId(string $publicId): int
    {
        $organization = DB::table('organizations')
            ->where('public_id', $publicId)
            ->whereNull('deleted_at')
            ->first();

        abort_unless($organization, 404);

        return (int) $organization->id;
    }

    private function page(Request $request): int
    {
        $data = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
        ]);

        return (int) ($data['page'] ?? 1);
    }
}
