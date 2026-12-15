<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Services\StockTransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockTransferController
{
    public function index(
        Request $request,
        string $organization
    ): JsonResponse {
        $organizationId = $this->organizationId($organization);

        $records = DB::table('stock_transfers')
            ->where('organization_id', $organizationId)
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json([
            'data' => $records->items(),
            'meta' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'total' => $records->total(),
            ],
        ]);
    }

    public function store(
        Request $request,
        string $organization,
        StockTransferService $service
    ): JsonResponse {
        $data = $request->validate([
            'source_balance_id' => [
                'required', 'integer', 'min:1',
            ],
            'destination_balance_id' => [
                'required', 'integer', 'min:1',
                'different:source_balance_id',
            ],
            'quantity_milli' => [
                'required', 'integer',
                'min:1', 'max:1000000000000',
            ],
            'request_key' => [
                'required', 'string', 'max:36',
                'regex:/\A[a-z0-9][a-z0-9_-]{0,35}\z/',
            ],
        ]);

        $organizationId = $this->organizationId($organization);
        $actor = (int) $request->user()->id;

        $result = DB::transaction(function () use (
            $organizationId, $data, $actor, $service
        ) {
            DB::table('organizations')
                ->where('id', $organizationId)
                ->lockForUpdate()
                ->first();

            $existing = DB::table('stock_transfers')
                ->where('organization_id', $organizationId)
                ->where('request_key', $data['request_key'])
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if (
                    (int) $existing->source_balance_id !==
                        (int) $data['source_balance_id']
                    || (int) $existing->destination_balance_id !==
                        (int) $data['destination_balance_id']
                    || (int) $existing->quantity_milli !==
                        (int) $data['quantity_milli']
                    || (int) $existing->actor_user_id !== $actor
                ) {
                    throw ValidationException::withMessages([
                        'request_key' =>
                            'This key identifies a different transfer.',
                    ]);
                }

                return [
                    'record' => $existing,
                    'created' => false,
                ];
            }

            $service->transfer(
                $organizationId,
                (int) $data['source_balance_id'],
                (int) $data['destination_balance_id'],
                (int) $data['quantity_milli'],
                $data['request_key'],
                $actor
            );

            $id = DB::table('stock_transfers')->insertGetId([
                'public_id' => (string) Str::ulid(),
                'organization_id' => $organizationId,
                'source_balance_id' => $data['source_balance_id'],
                'destination_balance_id' => $data['destination_balance_id'],
                'quantity_milli' => $data['quantity_milli'],
                'request_key' => $data['request_key'],
                'actor_user_id' => $actor,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'record' => DB::table('stock_transfers')->find($id),
                'created' => true,
            ];
        }, 3);

        return response()->json([
            'data' => $result['record'],
        ], $result['created'] ? 201 : 200);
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
