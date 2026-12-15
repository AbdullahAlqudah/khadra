<?php

namespace App\Modules\Commerce\Http\Controllers;

use App\Modules\Commerce\Payments\TransferPresenter;
use App\Modules\Commerce\Payments\TransferSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Modules\Customers\Models\Customer;
use App\Shared\Services\Authorization\WorkspaceContextService;
use App\Shared\Services\Authorization\ScopedAuthorizationService;

final class CustomerTransferController
{
    public function index(
        Request $request,
        TransferPresenter $presenter
    ): JsonResponse {
        $request->validate([
            'page' => 'sometimes|integer|min:1|max:10000',
        ]);

        $records = DB::table('payment_transfer_records')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(25);

        return response()->json([
            'data' => $records->getCollection()
                ->map(fn ($record) => $presenter->present($record))
                ->values(),

            'meta' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'total' => $records->total(),
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function store(
        Request $request,
        string $order,
        TransferSubmissionService $service,
        TransferPresenter $presenter
    ): JsonResponse {
        $data = $request->validate([
            'customer_public_id' => ['required', 'ulid'],
            'provider' => ['required', 'in:cliq,orange_money,bank_transfer'],
            'reference' => ['required', 'string', 'max:100'],
        ]);

        $actor = $request->user();

        app(WorkspaceContextService::class)->resolve(
            $actor,
            'customer:'.$data['customer_public_id'],
            'customer',
            true
        );

        $customer = Customer::query()
            ->where('public_id', $data['customer_public_id'])
            ->where('status', 'active')
            ->firstOrFail();

        if ($customer->organization_id !== null) {
            abort_unless(
                app(ScopedAuthorizationService::class)->canManage(
                    $actor,
                    $customer->organization_id
                ),
                403
            );
        }

        $record = $service->submit(
            (int) $actor->id,
            $order,
            $data,
            (int) $customer->id
        );

        return response()->json([
            'data' => $presenter->present($record),
        ], 200)->header('Cache-Control', 'no-store');
    }

    public function show(
        Request $request,
        string $transfer,
        TransferPresenter $presenter
    ): JsonResponse {
        $record = DB::table('payment_transfer_records')
            ->where('public_id', $transfer)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_unless($record, 404);

        return response()->json([
            'data' => $presenter->present($record),
        ])->header('Cache-Control', 'no-store');
    }
}