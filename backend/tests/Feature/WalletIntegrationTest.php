<?php

namespace Tests\Feature;

use App\Modules\Finance\Wallet\WalletIntegrityService;
use App\Modules\Finance\Wallet\WalletLedgerService;
use App\Modules\Finance\Wallet\WalletReadService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class WalletIntegrationTest extends TestCase
{
    public function test_wallet_schema_exists(): void
    {
        $this->assertTrue(app()->environment('testing'));

        $database = DB::connection()->getDatabaseName();

        $this->assertTrue(
            $database === ':memory:'
            || $database === 'khadra_testing_wamp_20261216_141205'
        );

        foreach ([
            'wallet_ledger_accounts',
            'wallet_ledger_transactions',
            'wallet_ledger_entries',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }
    }

    public function test_disabled_wallet_cannot_post(): void
    {
        config(['khadra-wallet.sandbox_enabled' => false]);

        $this->expectException(HttpException::class);

        app(WalletLedgerService::class)->transfer(
            1, 2, 100, 'wallet-test-key', 'order', 'test'
        );
    }

    public function test_wallet_integrity_report_is_readable(): void
    {
        $report = app(WalletIntegrityService::class)->inspect();

        $this->assertCount(4, $report['violations']);
        $this->assertFalse($report['live_enabled']);

        $this->assertSame(
            array_sum($report['violations']) === 0,
            $report['healthy']
        );
    }

    public function test_wallet_read_service_resolves(): void
    {
        $this->assertInstanceOf(
            WalletReadService::class,
            app(WalletReadService::class)
        );
    }

    public function test_wallet_routes_are_authenticated_and_read_only(): void
    {
        foreach ([
            'wallet.index',
            'wallet.history',
            'admin.finance.wallet-integrity',
        ] as $name) {
            $route = collect(Route::getRoutes()->getRoutes())
                ->first(fn ($route) =>
                    str_ends_with(
                        (string) $route->getName(),
                        $name
                    )
                );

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
            $this->assertNotContains('POST', $route->methods());

            if (str_starts_with($name, 'admin.')) {
                $this->assertContains(
                    'admin.2fa',
                    $route->gatherMiddleware()
                );

                $this->assertContains(
                    'role:super_admin',
                    $route->gatherMiddleware()
                );
            }
        }
    }
}