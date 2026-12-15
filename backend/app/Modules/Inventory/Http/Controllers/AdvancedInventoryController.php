<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Services\AdvancedInventoryService;
use App\Modules\Inventory\Services\InventoryDocumentService;
use App\Modules\Inventory\Services\WarehouseLocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdvancedInventoryController extends Controller
{
    public function __construct(
        private InventoryDocumentService $documents,
        private AdvancedInventoryService $posting,
        private WarehouseLocationService $locations
    ) {}

    public function index(
        Request $request,
        string $organization,
        string $resource
    ) {
        $data = $request->validate([
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        return response()->json([
            'data' => $this->documents->index(
                $this->organizationId($organization),
                $resource,
                (int) ($data['page'] ?? 1)
            ),
        ]);
    }

    public function show(
        string $organization,
        string $resource,
        string $document
    ) {
        return response()->json([
            'data' => $this->documents->show(
                $this->organizationId($organization),
                $resource,
                $document
            ),
        ]);
    }

    public function store(
        Request $request,
        string $organization,
        string $resource
    ) {
        $org = $this->organizationId($organization);
        $actor = (int) $request->user()->id;
        $input = $request->all();

        $result = match ($resource) {
            'issues' => $this->documents
                ->createIssue($org, $actor, $input),

            'returns' => $this->documents
                ->createReturn($org, $actor, $input),

            'write-offs' => $this->documents
                ->createWriteOff($org, $actor, $input),

            'reconciliations' => $this->documents
                ->createReconciliation($org, $actor, $input),

            default => abort(404),
        };

        return response()->json(['data' => $result], 201);
    }

    public function post(
        Request $request,
        string $organization,
        string $resource,
        string $document
    ) {
        $org = $this->organizationId($organization);
        $actor = (int) $request->user()->id;

        $result = match ($resource) {
            'issues' => $this->posting
                ->postIssue($org, $document, $actor),

            'returns' => $this->posting
                ->postReturn($org, $document, $actor),

            'write-offs' => $this->posting
                ->postWriteOff($org, $document, $actor),

            'reconciliations' => $this->posting
                ->postReconciliation($org, $document, $actor),

            default => abort(404),
        };

        return response()->json(['data' => $result]);
    }

    public function cancel(
        Request $request,
        string $organization,
        string $resource,
        string $document
    ) {
        return response()->json([
            'data' => $this->documents->cancel(
                $this->organizationId($organization),
                $resource,
                $document,
                (int) $request->user()->id
            ),
        ]);
    }

    public function warehouses(string $organization)
    {
        return response()->json([
            'data' => $this->locations->warehouses(
                $this->organizationId($organization)
            ),
        ]);
    }

    public function locations(
        string $organization,
        int $warehouse
    ) {
        return response()->json([
            'data' => $this->locations->index(
                $this->organizationId($organization),
                $warehouse
            ),
        ]);
    }

    public function storeLocation(
        Request $request,
        string $organization,
        int $warehouse
    ) {
        return response()->json([
            'data' => $this->locations->create(
                $this->organizationId($organization),
                $warehouse,
                $request->all()
            ),
        ], 201);
    }

    public function updateLocation(
        Request $request,
        string $organization,
        int $warehouse,
        string $location
    ) {
        return response()->json([
            'data' => $this->locations->update(
                $this->organizationId($organization),
                $warehouse,
                $location,
                $request->all()
            ),
        ]);
    }

    public function locationStatus(
        Request $request,
        string $organization,
        int $warehouse,
        string $location
    ) {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        return response()->json([
            'data' => $this->locations->setActive(
                $this->organizationId($organization),
                $warehouse,
                $location,
                (bool) $data['is_active']
            ),
        ]);
    }

    public function batches(
        Request $request,
        string $organization
    ) {
        return response()->json([
            'data' => $this->locations->batches(
                $this->organizationId($organization),
                $request->all()
            ),
        ]);
    }

    private function organizationId(string $publicId): int
    {
        $id = DB::table('organizations')
            ->where('public_id', $publicId)
            ->whereNull('deleted_at')
            ->value('id');

        abort_unless($id, 404);

        return (int) $id;
    }
}
