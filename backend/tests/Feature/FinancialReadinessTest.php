<?php

namespace Tests\Feature;

use App\Modules\Finance\Services\FinancialReadinessService;
use App\Modules\Finance\Wallet\WalletHistoryAuditService;
use App\Modules\Subscriptions\Services\SubscriptionPaymentReadinessService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class FinancialReadinessTest extends TestCase
{
    public function test_report_does_not_enable_live_posting(): void
    {
        $report = app(FinancialReadinessService::class)->inspect();

        $this->assertFalse(
            $report['live_financial_posting_enabled']
        );

        $this->assertFalse($report['production_ready']);
        $this->assertFalse($report['wallet']['live_enabled']);

        $this->assertFalse(
            $report['subscriptions']['paid_activation_enabled']
        );
    }

    public function test_all_payment_providers_are_reported(): void
    {
        $report = app(FinancialReadinessService::class)->inspect();

        $this->assertCount(6, $report['providers']);

        foreach ($report['providers'] as $provider) {
            if ($provider['provider'] !== 'sandbox') {
                $this->assertFalse($provider['enabled']);
            }
        }
    }

    public function test_health_matches_violation_counts(): void
    {
        $report = app(FinancialReadinessService::class)->inspect();

        $this->assertSame(
            array_sum($report['violations']) === 0,
            $report['healthy']
        );
    }

    public function test_pending_subscriptions_match_database(): void
    {
        $report = app(FinancialReadinessService::class)->inspect();

        $expected = DB::table('user_subscriptions')
            ->where('price_minor', '>', 0)
            ->where('status', 'pending')
            ->count();

        $this->assertSame(
            $expected,
            $report['subscriptions']['pending_paid']
        );
    }

    public function test_missing_subscription_is_not_disclosed(): void
    {
        $this->expectException(NotFoundHttpException::class);

        app(SubscriptionPaymentReadinessService::class)
            ->inspect(0, (string) Str::ulid());
    }

    public function test_wallet_history_audit_is_read_only(): void
    {
        $before = DB::table('wallet_ledger_entries')
            ->orderBy('id')
            ->get()
            ->toJson();

        $report = app(WalletHistoryAuditService::class)->inspect();

        $after = DB::table('wallet_ledger_entries')
            ->orderBy('id')
            ->get()
            ->toJson();

        $this->assertSame($before, $after);

        $this->assertSame(
            $report['invalid_accounts'] === 0,
            $report['healthy']
        );
    }

    public function test_financial_admin_route_is_protected(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route) => str_ends_with(
                $route->uri(),
                'admin/finance/financial-readiness'
            ));

        $this->assertNotNull($route);

        foreach ([
            'auth:web',
            'stateful.session',
            'session.security',
            'account.active',
            'admin.2fa',
            'role:super_admin',
            'sensitive.no-cache',
        ] as $middleware) {
            $this->assertContains(
                $middleware,
                $route->gatherMiddleware()
            );
        }

        $this->assertContains('GET', $route->methods());
        $this->assertNotContains('POST', $route->methods());
    }

    public function test_subscription_readiness_route_is_protected(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route) => str_ends_with(
                $route->uri(),
                'subscriptions/{subscription}/payment-readiness'
            ));

        $this->assertNotNull($route);

        foreach ([
            'auth:web',
            'session.security',
            'account.active',
            'sensitive.no-cache',
        ] as $middleware) {
            $this->assertContains(
                $middleware,
                $route->gatherMiddleware()
            );
        }

        $this->assertContains('GET', $route->methods());
    }
}