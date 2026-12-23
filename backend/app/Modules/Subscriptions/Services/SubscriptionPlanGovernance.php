<?php

namespace App\Modules\Subscriptions\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class SubscriptionPlanGovernance
{
    public function features(int $plan, bool $lock = false): array
    {
        $query = DB::table('subscription_plan_features')->where('subscription_plan_id', $plan)->orderBy('feature_code');
        if ($lock) $query->lockForUpdate();
        return $this->normalize($query->get(['feature_code', 'feature_limit']));
    }

    private function normalize(iterable $rows): array
    {
        $features = [];
        foreach ($rows as $row) {
            $row = (object) $row;
            $features[] = [
                'feature_code' => (string) $row->feature_code,
                'feature_limit' => $row->feature_limit === null ? null : (int) $row->feature_limit,
            ];
        }
        usort($features, static fn ($a, $b) => strcmp($a['feature_code'], $b['feature_code']));
        return $features;
    }

    public function describe(object $plan, object $currency, array $features): array
    {
        $data = [
            'public_id' => (string) $plan->public_id,
            'code' => (string) $plan->code,
            'name_ar' => (string) $plan->name_ar,
            'name_en' => (string) $plan->name_en,
            'currency_id' => (int) $plan->currency_id,
            'currency' => (string) $currency->code,
            'currency_decimals' => (int) $currency->decimal_places,
            'currency_active' => (bool) $currency->is_active,
            'price_minor' => (string) $plan->price_minor,
            'billing_interval' => (string) $plan->billing_interval,
            'is_active' => (bool) $plan->is_active,
            'features' => $this->normalize($features),
        ];
        $data['revision'] = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
        return $data;
    }

    public function current(object $plan, bool $lock = false): array
    {
        $query = DB::table('currencies')->where('id', $plan->currency_id);
        if ($lock) $query->lockForUpdate();
        $currency = $query->first();
        abort_unless($currency, 422, 'Plan currency unavailable.');
        return $this->describe($plan, $currency, $this->features((int) $plan->id, $lock));
    }

    public function decorate($page)
    {
        $groups = DB::table('subscription_plan_features')
            ->whereIn('subscription_plan_id', $page->getCollection()->pluck('id')->all())
            ->orderBy('feature_code')->get()->groupBy('subscription_plan_id');

        return $page->through(function ($plan) use ($groups) {
            $description = $this->describe($plan, (object) [
                'code' => $plan->currency,
                'decimal_places' => $plan->currency_decimals,
                'is_active' => $plan->currency_active,
            ], $this->normalize($groups->get($plan->id, [])));
            return (object) array_merge((array) $plan, $description);
        });
    }

    public function assertRevision(array $description, ?string $expected): void
    {
        abort_if($expected !== null && !hash_equals($description['revision'], $expected),
            409, 'Plan terms changed. Refresh and review the current offer.');
    }

    public function audit(int $plan, ?int $actor, string $action, ?array $previous, array $current, string $reason): void
    {
        DB::table('audit_logs')->insert([
            'public_id' => (string) Str::ulid(),
            'actor_user_id' => $actor,
            'module' => 'subscriptions',
            'action' => $action,
            'subject_type' => 'subscription_plan',
            'subject_id' => $plan,
            'old_values' => $previous === null ? null : json_encode($previous, JSON_THROW_ON_ERROR),
            'new_values' => json_encode($current, JSON_THROW_ON_ERROR),
            'metadata' => json_encode(['reason' => $reason], JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }

    public function revise(string $publicId, int $actor, array $input): array
    {
        $data = Validator::make($input, [
            'revision' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'currency_id' => ['required', 'integer'],
            'price_minor' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'billing_interval' => ['required', 'in:monthly,yearly'],
            'is_active' => ['required', 'boolean'],
            'features' => ['present', 'array', 'max:100'],
            'features.*.feature_code' => ['required', 'string', 'regex:/^[a-zA-Z0-9_-]{1,80}$/D', 'distinct:ignore_case'],
            'features.*.feature_limit' => ['present', 'nullable', 'integer', 'min:0', 'max:1000000'],
            'reason' => ['required', 'string', 'max:500'],
        ])->validate();

        return DB::transaction(function () use ($publicId, $actor, $data) {
            $plan = DB::table('subscription_plans')->where('public_id', $publicId)->lockForUpdate()->first();
            abort_unless($plan, 404);
            $previous = $this->current($plan, true);
            $this->assertRevision($previous, $data['revision']);
            $currency = DB::table('currencies')->where('id', $data['currency_id'])->lockForUpdate()->first();
            abort_unless($currency && (!$data['is_active'] || $currency->is_active), 422, 'Invalid plan currency.');

            $updates = [
                'name_ar' => $data['name_ar'], 'name_en' => $data['name_en'],
                'currency_id' => (int) $data['currency_id'], 'price_minor' => $data['price_minor'],
                'billing_interval' => $data['billing_interval'], 'is_active' => (bool) $data['is_active'],
            ];
            $next = $this->describe((object) array_merge((array) $plan, $updates), $currency, $data['features']);
            if ($next['revision'] === $previous['revision']) return $previous;

            DB::table('subscription_plans')->where('id', $plan->id)
                ->update([...$updates, 'updated_at' => now()]);
            $features = $next['features'];
            $query = DB::table('subscription_plan_features')->where('subscription_plan_id', $plan->id);
            // Only the future plan definition is edited; existing subscription snapshots are immutable.
            if ($features === []) {
                $query->delete();
            } else {
                $query->whereNotIn('feature_code', array_column($features, 'feature_code'))->delete();
                DB::table('subscription_plan_features')->upsert(
                    array_map(fn ($row) => [
                        'subscription_plan_id' => $plan->id, ...$row,
                        'created_at' => now(), 'updated_at' => now(),
                    ], $features),
                    ['subscription_plan_id', 'feature_code'], ['feature_code', 'feature_limit', 'updated_at']
                );
            }
            $current = $this->current(DB::table('subscription_plans')->where('id', $plan->id)->lockForUpdate()->first(), true);
            abort_unless($current['revision'] === $next['revision'], 409, 'Plan revision could not be verified.');
            $this->audit((int) $plan->id, $actor, 'plan_revised', $previous, $current, $data['reason']);
            return $current;
        }, 3);
    }

    public function history(string $publicId)
    {
        $plan = DB::table('subscription_plans')->where('public_id', $publicId)->first();
        abort_unless($plan, 404);
        return DB::table('audit_logs')->where('module', 'subscriptions')
            ->where('subject_type', 'subscription_plan')->where('subject_id', $plan->id)
            ->orderByDesc('id')->paginate(15, ['id','action','actor_user_id','old_values','new_values','metadata','created_at'])
            ->through(static function ($event) {
                foreach (['old_values','new_values','metadata'] as $field) {
                    $event->$field = $event->$field === null ? null : json_decode($event->$field, true);
                }
                return $event;
            });
    }

    public function renewalOffer(int $user, string $publicId): array
    {
        return DB::transaction(function () use ($user, $publicId) {
            $record = DB::table('user_subscriptions')->where('user_id', $user)
                ->where('public_id', $publicId)->first();
            abort_unless($record, 404);
            $elapsed = $record->status === 'active' && $record->starts_at && $record->ends_at
                && $record->ends_at > $record->starts_at && $record->ends_at <= now()->toDateTimeString();
            abort_unless($record->status === 'expired' || $elapsed, 422, 'Only expired subscriptions can be renewed.');
            $plan = DB::table('subscription_plans')->find($record->subscription_plan_id);
            abort_unless($plan, 404);
            $offer = $this->current($plan);
            abort_unless($offer['is_active'] && $offer['currency_active'], 422, 'Plan unavailable.');
            return $offer;
        }, 3);
    }
}
