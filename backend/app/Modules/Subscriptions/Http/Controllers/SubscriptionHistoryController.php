<?php

namespace App\Modules\Subscriptions\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class SubscriptionHistoryController
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => [
                'nullable',
                'in:pending,active,cancelled,expired',
            ],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);

        $now = now();

        $query = DB::table('user_subscriptions as s')
            ->join(
                'subscription_plans as p',
                'p.id',
                '=',
                's.subscription_plan_id'
            )
            ->where('s.user_id', $request->user()->id);

        $effective = "CASE
            WHEN s.status = 'active'
                AND s.ends_at <= ?
                AND s.ends_at > s.starts_at
            THEN 'expired'
            ELSE s.status
            END";

        if (!empty($data['status'])) {
            $query->whereRaw(
                "($effective) = ?",
                [$now, $data['status']]
            );
        }

        $records = $query->select([
            's.public_id',
            'p.name_ar',
            'p.name_en',
            's.price_minor',
            's.currency',
            's.currency_decimals',
            's.billing_interval',
            's.starts_at',
            's.ends_at',
            's.cancelled_at',
            's.created_at',
        ])->selectRaw(
            "$effective AS status",
            [$now]
        )->orderByDesc('s.id')->paginate(25);

        return response()->json([
            'data' => $records->items(),
            'meta' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'total' => $records->total(),
            ],
        ])->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }
}