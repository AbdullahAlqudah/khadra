<?php

namespace App\Modules\Subscriptions\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function plans(bool $public = false)
    {
        return DB::table('subscription_plans as p')
            ->join('currencies as c', 'c.id', '=', 'p.currency_id')
            ->when($public, fn ($q) => $q
                ->where('p.is_active', true)
                ->where('c.is_active', true))
            ->orderByDesc('p.id')
            ->paginate(25, [
                'p.*',
                'c.code as currency',
                'c.decimal_places as currency_decimals',
            ]);
    }

    public function createPlan(array $input): object
    {
        $data = Validator::make($input, [
            'code' => 'required|string|max:50|alpha_dash|unique:subscription_plans,code',
            'name_ar' => 'required|string|max:150',
            'name_en' => 'required|string|max:150',
            'currency_id' => 'required|integer',
            'price_minor' => 'required|integer|min:0|max:1000000000000',
            'billing_interval' => 'required|in:monthly,yearly',
            'is_active' => 'required|boolean',
        ])->validate();

        $currency = DB::table('currencies')
            ->where('id', $data['currency_id'])
            ->where('is_active', true)->first();

        abort_unless($currency, 422, 'Invalid currency.');

        $id = DB::table('subscription_plans')->insertGetId([
            ...$data,
            'public_id' => (string) Str::ulid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('subscription_plans')->find($id);
    }

    public function setFeature(string $plan, array $input): void
    {
        $data = Validator::make($input, [
            'feature_code' => 'required|alpha_dash|max:80',
            'feature_limit' => 'nullable|integer|min:0|max:1000000',
        ])->validate();

        DB::transaction(function () use ($plan, $data) {
            $record = DB::table('subscription_plans')
                ->where('public_id', $plan)
                ->lockForUpdate()->first();

            abort_unless($record, 404);

            DB::table('subscription_plan_features')->upsert([[
                'subscription_plan_id' => $record->id,
                'feature_code' => $data['feature_code'],
                'feature_limit' => $data['feature_limit'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]], [
                'subscription_plan_id',
                'feature_code',
            ], ['feature_limit', 'updated_at']);
        });
    }

    public function requestPlan(int $user, array $input): object
    {
        $data = Validator::make($input, [
            'plan' => 'required|ulid',
            'request_key' => 'required|uuid',
        ])->validate();

        return DB::transaction(function () use ($user, $data) {
            $owner = DB::table('users')->where('id', $user)
                ->lockForUpdate()->first();

            abort_unless($owner, 404);

            app(SubscriptionExpiryService::class)
                ->expireForUser($user, now());

            $plan = DB::table('subscription_plans')
                ->where('public_id', $data['plan'])
                ->lockForUpdate()->first();

            abort_unless($plan, 404);

            $existing = DB::table('user_subscriptions')
                ->where('user_id', $user)
                ->where('request_key', $data['request_key'])->first();

            if ($existing) {
                abort_unless(
                    (int) $existing->subscription_plan_id === (int) $plan->id,
                    422,
                    'Request key conflict.'
                );

                return $existing;
            }

            abort_unless($plan->is_active, 422, 'Inactive plan.');

            $pending = DB::table('user_subscriptions')
                ->where('user_id', $user)
                ->where('subscription_plan_id', $plan->id)
                ->where('status', 'pending')
                ->exists();

            abort_if(
                $pending,
                422,
                'A pending request already exists for this plan.'
            );

            $currency = DB::table('currencies')
                ->where('id', $plan->currency_id)
                ->where('is_active', true)->first();

            abort_unless($currency, 422, 'Inactive currency.');

            $features = DB::table('subscription_plan_features')
                ->where('subscription_plan_id', $plan->id)
                ->orderBy('feature_code')
                ->get(['feature_code', 'feature_limit'])
                ->map(fn ($feature) => [
                    'feature_code' => $feature->feature_code,
                    'feature_limit' => $feature->feature_limit === null
                        ? null
                        : (int) $feature->feature_limit,
                ])->values();

            $id = DB::table('user_subscriptions')->insertGetId([
                'public_id' => (string) Str::ulid(),
                'user_id' => $user,
                'subscription_plan_id' => $plan->id,
                'price_minor' => $plan->price_minor,
                'currency' => $currency->code,
                'currency_decimals' => $currency->decimal_places,
                'billing_interval' => $plan->billing_interval,
                'features_snapshot' => json_encode($features, JSON_THROW_ON_ERROR),
                'status' => 'pending',
                'request_key' => $data['request_key'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table('user_subscriptions')->find($id);
        }, 3);
    }

    public function activateFree(string $subscription, int $actor): object
    {
        return DB::transaction(function () use ($subscription, $actor) {
            $reference = DB::table('user_subscriptions')
                ->where('public_id', $subscription)->first();

            abort_unless($reference, 404);

            $owner = DB::table('users')
                ->where('id', $reference->user_id)
                ->lockForUpdate()->first();

            abort_unless($owner, 404);

            app(SubscriptionExpiryService::class)
                ->expireForUser((int) $owner->id, now());

            $record = DB::table('user_subscriptions')
                ->where('id', $reference->id)
                ->lockForUpdate()->first();

            if ($record->status === 'active') {
                abort_unless(
                    (new SubscriptionPeriodPolicy())->active(
                        $record,
                        now()
                    ),
                    422,
                    'Subscription has expired. Request a new subscription.'
                );

                return $record;
            }

            abort_unless(
                $record->status === 'pending' &&
                (int) $record->price_minor === 0,
                422,
                'Only free pending subscriptions can be activated.'
            );

            $plan = DB::table('subscription_plans')
                ->where('id', $record->subscription_plan_id)
                ->lockForUpdate()
                ->first();

            abort_unless(
                $plan && $plan->is_active,
                422,
                'Subscription plan is no longer available.'
            );

            $exists = DB::table('user_subscriptions')
                ->where('user_id', $record->user_id)
                ->where('status', 'active')
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'subscription' => 'An active subscription already exists.',
                ]);
            }

            $start = now();

            $end = (new SubscriptionPeriodPolicy())->end(
                $start,
                $record->billing_interval
            );

            DB::table('user_subscriptions')->where('id', $record->id)
                ->update([
                    'status' => 'active',
                    'activated_by' => $actor,
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'updated_at' => now(),
                ]);

            return DB::table('user_subscriptions')->find($record->id);
        }, 3);
    }

    public function subscriptions(?int $user = null)
    {
        return DB::table('user_subscriptions')
            ->when($user !== null, fn ($q) => $q->where('user_id', $user))
            ->orderByDesc('id')->paginate(25);
    }

    public function cancel(int $user, string $publicId): void
    {
        DB::transaction(function () use ($user, $publicId) {
            $owner = DB::table('users')
                ->where('id', $user)
                ->lockForUpdate()
                ->first(['id']);

            abort_unless($owner, 404);

            $record = DB::table('user_subscriptions')
                ->where('user_id', $user)
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            if ($record->status === 'cancelled') {
                return;
            }

            abort_unless(
                (new SubscriptionLifecycle())->canTransition(
                    $record->status,
                    'cancelled'
                ),
                422,
                'Subscription cannot be cancelled.'
            );

            if ($record->status === 'active') {
                abort_unless(
                    (new SubscriptionPeriodPolicy())->active(
                        $record,
                        now()
                    ),
                    422,
                    'Subscription is no longer active.'
                );
            }

            DB::table('user_subscriptions')
                ->where('id', $record->id)
                ->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                    'updated_at' => now(),
                ]);
        }, 3);
    }
}