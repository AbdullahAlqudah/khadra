<?php

namespace Tests\Feature;

use App\Modules\Finance\Services\PartnerCommissionService;
use App\Modules\Subscriptions\Services\SubscriptionEntitlementService;
use App\Modules\Subscriptions\Services\SubscriptionPlanGovernance;
use App\Modules\Subscriptions\Services\SubscriptionRenewalService;
use App\Modules\Subscriptions\Services\SubscriptionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\Support\CreatesBusinessTestData;
use Tests\TestCase;

final class SubscriptionPlanGovernanceTest extends TestCase
{
    use DatabaseTransactions, CreatesBusinessTestData;

    private function plan(int $actor, int $price = 0): object
    {
        $currency = DB::table('currencies')->where('is_active', true)->first();
        if (!$currency) {
            $id = DB::table('currencies')->insertGetId([
                'code' => 'XTS', 'name_ar' => 'Test', 'name_en' => 'Test',
                'decimal_places' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $currency = DB::table('currencies')->find($id);
        }

        $service = app(SubscriptionService::class);
        $plan = $service->createPlan([
            'code' => 'test-'.Str::ulid(), 'name_ar' => 'Test plan AR', 'name_en' => 'Test plan',
            'currency_id' => $currency->id, 'price_minor' => $price,
            'billing_interval' => 'monthly', 'is_active' => true,
        ], $actor);
        $service->setFeature($plan->public_id, ['feature_code' => 'ai_chat', 'feature_limit' => 7], $actor);
        return $plan;
    }

    private function offer(object $plan): array
    {
        return app(SubscriptionPlanGovernance::class)->current(DB::table('subscription_plans')->find($plan->id));
    }

    private function input(object $plan, array $override = []): array
    {
        return array_merge($this->offer($plan), ['reason' => 'Test revision'], $override);
    }

    private function request(int $user, object $plan, ?string $revision = null, ?string $key = null): object
    {
        return app(SubscriptionService::class)->requestPlan($user, [
            'plan' => $plan->public_id, 'request_key' => $key ?? (string) Str::uuid(),
            'plan_revision' => $revision ?? $this->offer($plan)['revision'],
        ]);
    }

    private function assertHttp(int $status, callable $call): void
    {
        try {
            $call();
            $this->fail('Expected HTTP exception '.$status);
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame($status, $exception->getStatusCode());
        }
    }

    public function test_catalog_has_exact_quote_and_features(): void
    {
        $actor = $this->createTestUser();
        $plan = $this->plan($actor->id);
        $row = app(SubscriptionService::class)->plans(true)->getCollection()->firstWhere('id', $plan->id);
        $this->assertNotNull($row);
        $this->assertSame($this->offer($plan)['revision'], $row->revision);
        $this->assertSame([['feature_code' => 'ai_chat', 'feature_limit' => 7]], $row->features);
    }

    public function test_revision_records_audit_and_preserves_existing_snapshot_and_replay(): void
    {
        $actor = $this->createTestUser();
        $customer = $this->createTestUser();
        $plan = $this->plan($actor->id);
        $before = $this->offer($plan);
        $key = (string) Str::uuid();
        $request = $this->request($customer->id, $plan, $before['revision'], $key);
        $service = app(SubscriptionPlanGovernance::class);
        $after = $service->revise($plan->public_id, $actor->id, $this->input($plan, [
            'price_minor' => 5400, 'features' => [['feature_code'=>'reports','feature_limit'=>null]],
        ]));
        $this->assertNotSame($before['revision'], $after['revision']);
        $fresh = DB::table('user_subscriptions')->find($request->id);
        $this->assertSame('0', (string) $fresh->price_minor);
        $this->assertSame($request->features_snapshot, $fresh->features_snapshot);
        $this->assertSame($request->id, $this->request($customer->id, $plan, $before['revision'], $key)->id);
        $this->assertDatabaseHas('audit_logs', [
            'module'=>'subscriptions','action'=>'plan_revised','subject_id'=>$plan->id,'actor_user_id'=>$actor->id,
        ]);
        $event = $service->history($plan->public_id)->items()[0];
        $this->assertSame($before['revision'], $event->old_values['revision']);
        $this->assertSame($after['revision'], $event->new_values['revision']);
    }

    public function test_stale_offer_and_stale_admin_edit_do_not_mutate_records(): void
    {
        $actor = $this->createTestUser();
        $customer = $this->createTestUser();
        $plan = $this->plan($actor->id);
        $stale = $this->input($plan);
        $governance = app(SubscriptionPlanGovernance::class);
        $governance->revise($plan->public_id, $actor->id, $this->input($plan, ['price_minor' => 100]));
        $this->assertHttp(409, fn () => $this->request($customer->id, $plan, $stale['revision']));
        $this->assertHttp(409, fn () => $governance->revise($plan->public_id, $actor->id, $stale));
        $this->assertDatabaseMissing('user_subscriptions', ['user_id' => $customer->id]);
        $this->assertSame('100', $this->offer($plan)['price_minor']);
    }

    public function test_retired_plan_not_listed_and_paid_request_cannot_activate(): void
    {
        $actor = $this->createTestUser();
        $customer = $this->createTestUser();
        $plan = $this->plan($actor->id, 500);
        $record = $this->request($customer->id, $plan);
        $this->assertHttp(422, fn () => app(SubscriptionService::class)->activateFree($record->public_id, $actor->id));
        $this->assertDatabaseHas('user_subscriptions', ['id' => $record->id, 'status' => 'pending']);
        app(SubscriptionPlanGovernance::class)->revise($plan->public_id, $actor->id, $this->input($plan, ['is_active' => false]));
        $list = app(SubscriptionService::class)->plans(true)->getCollection();
        $this->assertFalse($list->contains('id', $plan->id));
        $this->assertHttp(422, fn () => $this->request($this->createTestUser()->id, $plan));
    }

    public function test_renewal_offer_scoped_and_revalidates_current_terms(): void
    {
        $actor = $this->createTestUser();
        $customer = $this->createTestUser();
        $plan = $this->plan($actor->id);
        $record = $this->request($customer->id, $plan);
        $active = app(SubscriptionService::class)->activateFree($record->public_id, $actor->id);
        DB::table('user_subscriptions')->where('id', $active->id)->update([
            'starts_at' => now()->subMonths(2), 'ends_at' => now()->subMonth(),
        ]);
        $governance = app(SubscriptionPlanGovernance::class);
        $this->assertHttp(404, fn () => $governance->renewalOffer($actor->id, $record->public_id));
        $offer = $governance->renewalOffer($customer->id, $record->public_id);
        $governance->revise($plan->public_id, $actor->id, $this->input($plan, ['price_minor' => 250]));
        $renewal = app(SubscriptionRenewalService::class);
        $this->assertHttp(409, fn () => $renewal->request($customer->id, $record->public_id, (string) Str::uuid(), $offer['revision']));
        $current = $governance->renewalOffer($customer->id, $record->public_id);
        $next = $renewal->request($customer->id, $record->public_id, (string) Str::uuid(), $current['revision']);
        $this->assertSame('pending', $next->status);
        $this->assertSame('250', (string) $next->price_minor);
    }

    public function test_entitlements_fail_closed_with_conflicting_active_records(): void
    {
        $actor = $this->createTestUser();
        $customer = $this->createTestUser();
        $plan = $this->plan($actor->id);
        $record = $this->request($customer->id, $plan);
        app(SubscriptionService::class)->activateFree($record->public_id, $actor->id);
        $service = app(SubscriptionEntitlementService::class);
        $this->assertTrue($service->permits($customer->id, 'ai_chat', 6));
        $paid = $this->request($customer->id, $this->plan($actor->id, 333));
        DB::table('user_subscriptions')->where('id', $paid->id)->update([
            'status' => 'active', 'starts_at' => now()->subMinute(), 'ends_at' => now()->addMonth(),
        ]);
        $this->assertTrue($service->inspect($customer->id)['conflict']);
        $this->assertFalse($service->permits($customer->id, 'ai_chat'));
    }

    public function test_commission_preview_matches_existing_sandbox_policy_boundaries(): void
    {
        config(['marketplace.sandbox_settlement.commission_bps' => 800]);
        $service = app(PartnerCommissionService::class);
        $policy = (object) [
            'founding_started_at' => '2026-01-01 00:00:00',
            'founding_expires_at' => '2026-04-01 00:00:00',
            'founding_revoked_at' => null, 'custom_commission_bps' => 550,
        ];
        $during = CarbonImmutable::parse('2026-02-01', 'UTC');
        $this->assertSame(0, $service->withPreview($policy, $during)->effective_sandbox_bps);
        $this->assertSame('active', $policy->founding_state);
        $this->assertSame(550, $service->withPreview($policy, CarbonImmutable::parse('2026-04-01', 'UTC'))->effective_sandbox_bps);
        $this->assertSame('expired', $policy->founding_state);
        $policy->founding_revoked_at = '2026-01-20 00:00:00';
        $this->assertSame(550, $service->withPreview($policy, $during)->effective_sandbox_bps);
        $this->assertSame('revoked', $policy->founding_state);
    }

    public function test_new_routes_preserve_authentication_and_admin_second_factor(): void
    {
        foreach (['operations.plans.revise','operations.plans.revision-history','operations.subscriptions.renewal-offer'] as $name) {
            $route = Route::getRoutes()->getByName('api.v1.' . $name);
            $this->assertNotNull($route);
            foreach (['auth:web','account.active','session.security','sensitive.no-cache'] as $middleware) {
                $this->assertContains($middleware, $route->gatherMiddleware());
            }
            if (str_starts_with($name, 'operations.plans.')) {
                $this->assertContains('admin.2fa', $route->gatherMiddleware());
                $this->assertContains('role:super_admin', $route->gatherMiddleware());
            }
        }
    }
}
