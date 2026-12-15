<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdministrativeRateLimitIsolationTest extends TestCase
{
    public function test_report_routes_keep_security_and_isolated_limits(): void
    {
        $routes = app('router')->getRoutes();

        $expected = [
            'admin.finance.commerce-monitor' => 5,
            'admin.finance.monetization-integrity' => 5,
            'admin.finance.subscription-report' => 5,
            'admin.finance.financial-readiness' => 10,
            'admin.finance.external-payments' => 10,
            'admin.finance.transfer-integrity' => 10,
            'admin.finance.wallet-integrity' => 10,
            'admin.finance.payment-reconciliation' => 10,
            'admin.finance.transfers.history' => 20,
            'admin.inventory.integrity' => 5,
            'admin.inventory.batch-allocations' => 5,
            'admin.workforce.integrity' => 5,
            'admin.erp.readiness' => 5,
            'admin.erp.operations' => 5,
            'admin.erp.business-operations' => 10,
        ];

        foreach ($expected as $suffix => $limit) {
            $route = $routes->getByName('api.v1.'.$suffix)
                ?? $routes->getByName($suffix);

            $this->assertNotNull($route, $suffix);

            $middleware = $route->gatherMiddleware();

            foreach ([
                'auth:web',
                'stateful.session',
                'session.security',
                'account.active',
                'sensitive.no-cache',
                'admin.2fa',
                'role:super_admin',
            ] as $required) {
                $this->assertContains($required, $middleware);
            }

            $this->assertContains(
                "throttle:{$limit},1,khadra-{$suffix}:",
                $middleware
            );

            $this->assertContains('GET', $route->methods());
        }
    }

    private function configureIsolatedCache(): void
    {
        config([
            'cache.default' => 'array',
            'cache.limiter' => 'array',
        ]);

        app()->forgetInstance(
            \Illuminate\Cache\RateLimiter::class
        );

        Cache::store('array')->flush();
    }

    public function test_report_budgets_are_independent(): void
    {
        $this->configureIsolatedCache();

        Route::get('/_test/report-a', fn () => response()->json([
            'ok' => true,
        ]))->middleware('throttle:5,1,khadra-test-report-a:');

        Route::get('/_test/report-b', fn () => response()->json([
            'ok' => true,
        ]))->middleware('throttle:5,1,khadra-test-report-b:');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->getJson('/_test/report-a')->assertOk();
        }

        $this->getJson('/_test/report-a')
            ->assertStatus(429)
            ->assertHeader('Retry-After');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->getJson('/_test/report-b')->assertOk();
        }

        $this->getJson('/_test/report-b')->assertStatus(429);
    }

    public function test_report_requests_do_not_consume_write_budget(): void
    {
        $this->configureIsolatedCache();

        Route::get('/_test/read', fn () => response()->json([
            'ok' => true,
        ]))->middleware('throttle:5,1,khadra-test-read:');

        Route::post('/_test/write', fn () => response()->json([
            'ok' => true,
        ]))->middleware('throttle:2,1,khadra-test-write:');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->getJson('/_test/read')->assertOk();
        }

        $this->getJson('/_test/read')->assertStatus(429);

        $this->postJson('/_test/write')->assertOk();
        $this->postJson('/_test/write')->assertOk();
        $this->postJson('/_test/write')->assertStatus(429);
    }
}