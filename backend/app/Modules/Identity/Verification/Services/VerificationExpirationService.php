<?php

namespace App\Modules\Identity\Verification\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VerificationExpirationService
{
    public function __construct(
        private readonly ExpertEligibilityService $eligibility
    ) {}

    public function expire(): array
    {
        return [
            'verification_requests' => $this->expireRequests(),
            'qualifications' => $this->expireQualifications(),
            'partner_activities' => $this->expireActivities(),
            'expert_profiles' => $this->reviewExpertProfiles(),
        ];
    }

    private function expireRequests(): int
    {
        $count = 0;

        DB::table('verification_requests')
            ->where('status', 'approved')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->select('id')
            ->chunkById(
                100,
                function (Collection $requests) use (&$count): void {
                    foreach ($requests as $request) {
                        if ($this->expireRequest($request->id)) {
                            $count++;
                        }
                    }
                }
            );

        return $count;
    }

    private function expireRequest(int $requestId): bool
    {
        return DB::transaction(function () use (
            $requestId
        ): bool {
            $request = DB::table('verification_requests')
                ->where('id', $requestId)
                ->lockForUpdate()
                ->first();

            if (
                !$request
                || $request->status !== 'approved'
                || $request->expires_at === null
                || now()->lessThan($request->expires_at)
            ) {
                return false;
            }

            DB::table('verification_requests')
                ->where('id', $requestId)
                ->update([
                    'status' => 'expired',
                    'updated_at' => now(),
                ]);

            DB::table('professional_qualifications')
                ->where('verification_request_id', $requestId)
                ->where('verification_status', 'verified')
                ->update([
                    'verification_status' => 'expired',
                    'updated_at' => now(),
                ]);

            $this->invalidateTarget($request);

            return true;

        }, 3);
    }

    private function invalidateTarget(object $request): void
    {
        $targets = [
            'organization_id' => 'organizations',
            'partner_id' => 'partners',
            'partner_activity_id' => 'partner_activities',
        ];

        foreach ($targets as $column => $table) {
            if ($request->{$column} === null) {
                continue;
            }

            $targetId = $request->{$column};

            $target = DB::table($table)
                ->where('id', $targetId)
                ->lockForUpdate()
                ->first();

            if (!$target) {
                continue;
            }

            $hasValidReplacement = DB::table(
                'verification_requests'
            )
                ->where($column, $targetId)
                ->where(
                    'verification_type_id',
                    $request->verification_type_id
                )
                ->where('status', 'approved')
                ->where(function (
                    \Illuminate\Database\Query\Builder $query
                ): void {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->exists();

            if ($hasValidReplacement) {
                continue;
            }

            DB::table($table)
                ->where('id', $targetId)
                ->where('verification_status', 'verified')
                ->update([
                    'verification_status' => 'expired',
                    'updated_at' => now(),
                ]);
        }
    }

    private function expireQualifications(): int
    {
        return DB::table('professional_qualifications')
            ->where('verification_status', 'verified')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now()->toDateString())
            ->update([
                'verification_status' => 'expired',
                'updated_at' => now(),
            ]);
    }

    private function expireActivities(): int
    {
        return DB::table('partner_activities')
            ->where('verification_status', 'verified')
            ->whereNotNull('license_expires_at')
            ->where(
                'license_expires_at',
                '<',
                now()->toDateString()
            )
            ->update([
                'verification_status' => 'expired',
                'updated_at' => now(),
            ]);
    }

    private function reviewExpertProfiles(): int
    {
        $count = 0;

        DB::table('expert_profiles')
            ->where(function (
                \Illuminate\Database\Query\Builder $query
            ): void {
                $query->where('verification_status', 'verified')
                    ->orWhere('is_public', true);
            })
            ->select(['id', 'user_id'])
            ->chunkById(
                100,
                function (Collection $profiles) use (&$count): void {
                    foreach ($profiles as $profile) {
                        if ($this->reviewExpertProfile(
                            $profile->id,
                            $profile->user_id
                        )) {
                            $count++;
                        }
                    }
                }
            );

        return $count;
    }

    private function reviewExpertProfile(
        int $profileId,
        int $userId
    ): bool {
        return DB::transaction(function () use (
            $profileId,
            $userId
        ): bool {
            $user = User::withTrashed()
                ->whereKey($userId)
                ->lockForUpdate()
                ->first();

            $profile = DB::table('expert_profiles')
                ->where('id', $profileId)
                ->lockForUpdate()
                ->first();

            if (!$profile) {
                return false;
            }

            if (
                $user
                && !$user->trashed()
                && $this->eligibility->isEligible($user)
            ) {
                return false;
            }

            DB::table('expert_profiles')
                ->where('id', $profileId)
                ->update([
                    'is_public' => false,
                    'verification_status' => 'unverified',
                    'updated_at' => now(),
                ]);

            return true;

        }, 3);
    }
}