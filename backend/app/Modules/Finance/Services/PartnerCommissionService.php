<?php

namespace App\Modules\Finance\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PartnerCommissionService
{
    public function resolveRate(
        int $activityId,
        CarbonInterface $at,
        int $defaultRate
    ): int {
        $policy = DB::table('partner_commission_policies as policy')
            ->join('partner_activities as activity',
                'activity.partner_id', '=', 'policy.partner_id')
            ->where('activity.id', $activityId)
            ->first(['policy.*']);

        if (!$policy) {
            return (new CommissionRatePolicy())
                ->validate($defaultRate);
        }

        return $this->effectiveRate($policy, $at, $defaultRate);
    }

    public function effectiveRate(
        object $policy,
        CarbonInterface $at,
        int $defaultRate
    ): int {
        if (
            $policy->founding_started_at &&
            $policy->founding_expires_at &&
            $at->greaterThanOrEqualTo(
                CarbonImmutable::parse($policy->founding_started_at, 'UTC')
            ) &&
            $at->lessThan(
                CarbonImmutable::parse($policy->founding_expires_at, 'UTC')
            ) &&
            (
                !$policy->founding_revoked_at ||
                $at->lessThan(
                    CarbonImmutable::parse($policy->founding_revoked_at, 'UTC')
                )
            )
        ) {
            return 0;
        }

        return (new CommissionRatePolicy())->validate(
            $policy->custom_commission_bps !== null
                ? (int) $policy->custom_commission_bps
                : $defaultRate
        );
    }

    public function index(array $input)
    {
        $data = Validator::make($input, [
            'search' => ['nullable', 'string', 'max:100'],
        ])->validate();

        return DB::table('partners as p')
            ->leftJoin('partner_commission_policies as policy',
                'policy.partner_id', '=', 'p.id')
            ->when($data['search'] ?? null, function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('p.partner_number', 'like', "%{$search}%")
                        ->orWhere('p.public_id', $search);
                });
            })
            ->orderByDesc('p.id')
            ->paginate(25, [
                'p.public_id',
                'p.partner_number',
                'p.partner_type',
                'p.status',
                'p.verification_status',
                'policy.custom_commission_bps',
                'policy.founding_started_at',
                'policy.founding_expires_at',
                'policy.founding_revoked_at',
            ])->through(fn ($row) => $this->withPreview($row, now('UTC')));
    }

    public function withPreview(object $row, CarbonInterface $at): object
    {
        $row->effective_sandbox_bps = null;
        $row->founding_state = 'not_enrolled';
        try {
            $start = $row->founding_started_at ? CarbonImmutable::parse($row->founding_started_at, 'UTC') : null;
            $end = $row->founding_expires_at ? CarbonImmutable::parse($row->founding_expires_at, 'UTC') : null;
            $revoked = $row->founding_revoked_at ? CarbonImmutable::parse($row->founding_revoked_at, 'UTC') : null;
            if (($start === null) !== ($end === null) || ($start && $end && !$end->greaterThan($start))
                || ($revoked && (!$start || $revoked->lessThan($start)))) {
                $row->founding_state = 'invalid';
                return $row;
            }
            if ($start && $end) {
                $row->founding_state = match (true) {
                    $revoked !== null && $at->greaterThanOrEqualTo($revoked) => 'revoked',
                    $at->lessThan($start) => 'scheduled',
                    $at->lessThan($end) => 'active',
                    default => 'expired',
                };
            }
            $default = filter_var(config('marketplace.sandbox_settlement.commission_bps'), FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0, 'max_range' => 10000],
            ]);
            if ($default !== false) {
                $row->effective_sandbox_bps = $this->effectiveRate($row, $at, $default);
            }
        } catch (\Exception) {
            $row->founding_state = 'invalid';
        }
        return $row;
    }

    public function change(
        string $partnerPublicId,
        int $actor,
        array $input
    ): object {
        $data = Validator::make($input, [
            'action' => [
                'required',
                'in:set_rate,reset_rate,activate_founding,revoke_founding',
            ],
            'commission_bps' => [
                'required_if:action,set_rate',
                'nullable',
                'integer',
                'between:0,10000',
            ],
            'reason' => ['required', 'string', 'max:500'],
        ])->validate();

        return DB::transaction(function () use (
            $partnerPublicId, $actor, $data
        ) {
            $partner = DB::table('partners')
                ->where('public_id', $partnerPublicId)
                ->lockForUpdate()->first();

            abort_unless($partner, 404);

            $query = DB::table('partner_commission_policies')
                ->where('partner_id', $partner->id);

            $previous = (clone $query)->lockForUpdate()->first();

            $now = now()->utc();

            if (!$previous) {
                DB::table('partner_commission_policies')->insert([
                    'public_id' => (string) Str::ulid(),
                    'partner_id' => $partner->id,
                    'updated_by' => $actor,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $changes = [
                'updated_by' => $actor,
                'updated_at' => $now,
            ];

            switch ($data['action']) {
                case 'set_rate':
                    $changes['custom_commission_bps'] =
                        $data['commission_bps'];
                    break;

                case 'reset_rate':
                    $changes['custom_commission_bps'] = null;
                    break;

                case 'activate_founding':
                    if (
                        $partner->status !== 'active' ||
                        $partner->verification_status !== 'verified'
                    ) {
                        $this->reject(
                            'The partner must be active and verified.'
                        );
                    }

                    if ($previous?->founding_started_at) {
                        $this->reject(
                            'The founding benefit can only be activated once.'
                        );
                    }

                    $eligible = DB::table('partner_activities')
                        ->where('partner_id', $partner->id)
                        ->where('status', 'active')
                        ->where('verification_status', 'verified')
                        ->where('approval_status', 'approved')
                        ->whereNotNull('approved_at')
                        ->whereNull('suspended_at')
                        ->where(function ($query) {
                            $query->whereNull('license_expires_at')
                                ->orWhere(
                                    'license_expires_at',
                                    '>',
                                    now()
                                );
                        })
                        ->exists();

                    $eligible = $eligible && \App\Modules\Partners\Models\PartnerActivity::query()
                        ->where('partner_id', $partner->id)
                        ->where('status', 'active')
                        ->where('verification_status', 'verified')
                        ->where('approval_status', 'approved')
                        ->whereNotNull('approved_at')
                        ->whereNull('suspended_at')
                        ->where(function ($query) {
                            $query->whereNull('license_expires_at')
                                ->orWhere('license_expires_at', '>', now());
                        })
                        ->get()
                        ->contains(fn ($activity) => $activity->canOperate());

                    $eligibility = new FoundingPartnerEligibility();

                    if (!$eligibility->allows(
                        $partner,
                        $eligible,
                        (bool) $previous?->founding_started_at
                    )) {
                        $this->reject(
                            'An active, verified and approved activity is required.'
                        );
                    }

                    $changes['founding_started_at'] = $now;
                    $changes['founding_expires_at'] =
                        $now->copy()->addDays(FoundingPartnerEligibility::BENEFIT_DAYS);
                    break;

                case 'revoke_founding':
                    if (
                        !$previous?->founding_started_at ||
                        $previous->founding_revoked_at ||
                        $now->greaterThanOrEqualTo(
                            CarbonImmutable::parse(
                                $previous->founding_expires_at, 'UTC'
                            )
                        )
                    ) {
                        $this->reject('No active founding benefit.');
                    }

                    $changes['founding_revoked_at'] = $now;
                    break;
            }

            $query->update($changes);

            $current = $query->first();

            DB::table('partner_commission_policy_events')->insert([
                'partner_id' => $partner->id,
                'actor_user_id' => $actor,
                'event_type' => $data['action'],
                'previous_state' => $previous
                    ? json_encode($previous, JSON_THROW_ON_ERROR)
                    : null,
                'new_state' => json_encode($current, JSON_THROW_ON_ERROR),
                'reason' => $data['reason'],
                'created_at' => $now,
            ]);

            return $current;
        }, 3);
    }

    public function history(string $partnerPublicId)
    {
        $partner = DB::table('partners')
            ->where('public_id', $partnerPublicId)->first();

        abort_unless($partner, 404);

        return DB::table('partner_commission_policy_events')
            ->where('partner_id', $partner->id)
            ->orderByDesc('id')
            ->paginate(25);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages([
            'policy' => $message,
        ]);
    }
}