<?php

namespace App\Modules\Subscriptions\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

final class SubscriptionExpiryService
{
    public function expireForUser(
        int $user,
        CarbonInterface $at
    ): int {
        return DB::transaction(function () use ($user, $at) {
            $owner = DB::table('users')
                ->where('id', $user)
                ->lockForUpdate()
                ->first(['id']);

            if (!$owner) {
                return 0;
            }

            return DB::table('user_subscriptions')
                ->where('user_id', $user)
                ->where('status', 'active')
                ->whereNotNull('starts_at')
                ->whereNotNull('ends_at')
                ->whereColumn('ends_at', '>', 'starts_at')
                ->where('ends_at', '<=', $at)
                ->update([
                    'status' => 'expired',
                    'updated_at' => now(),
                ]);
        }, 3);
    }

    public function run(): int
    {
        $at = now();
        $total = 0;

        DB::table('user_subscriptions')
            ->where('status', 'active')
            ->whereNotNull('starts_at')
            ->whereNotNull('ends_at')
            ->whereColumn('ends_at', '>', 'starts_at')
            ->where('ends_at', '<=', $at)
            ->select('id', 'user_id')
            ->chunkById(200, function ($rows) use ($at, &$total) {
                foreach ($rows->pluck('user_id')->unique() as $user) {
                    $total += $this->expireForUser(
                        (int) $user,
                        $at
                    );
                }
            });

        return $total;
    }
}