<?php

namespace Tests\Feature;

use App\Modules\Inventory\Services\ErpActionCenterService;
use App\Modules\Inventory\Services\StockExceptionService;
use App\Modules\Inventory\Services\BatchExpiryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ErpActionCenterTest extends TestCase
{
    public function test_report_structure(): void
    {
        $report = app(ErpActionCenterService::class)
            ->inspect();

        $this->assertCount(9, $report['findings']);
        $this->assertTrue($report['read_only']);

        $this->assertSame(
            count($report['findings']),
            array_sum($report['summary'])
        );
    }

    public function test_stock_counts_match_database(): void
    {
        $report = app(ErpActionCenterService::class)
            ->inspect();

        $findings = collect($report['findings'])
            ->keyBy('code');

        $this->assertSame(
            DB::table('stock_balances')
                ->where('on_hand_milli', 0)
                ->count(),
            $findings['out_of_stock']['count']
        );
    }

    public function test_expired_batch_counts_match_details(): void
    {
        $report = app(ErpActionCenterService::class)
            ->inspect();

        $details = app(BatchExpiryService::class)
            ->inspect('expired');

        $findings = collect($report['findings'])
            ->keyBy('code');

        $this->assertSame(
            $findings['expired_positive_batches']['count'],
            $details['meta']['total']
        );
    }

    public function test_stock_details_are_paginated(): void
    {
        $report = app(StockExceptionService::class)
            ->inspect('out_of_stock');

        $this->assertArrayHasKey('data', $report);
        $this->assertArrayHasKey('meta', $report);

        $this->assertLessThanOrEqual(
            25,
            count($report['data'])
        );
    }

    public function test_unknown_stock_filter_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(StockExceptionService::class)
            ->inspect('unknown');
    }

    public function test_action_center_is_read_only(): void
    {
        $before = DB::table('stock_balances')
            ->orderBy('id')
            ->get()
            ->toJson();

        app(ErpActionCenterService::class)->inspect();

        $this->assertSame(
            $before,
            DB::table('stock_balances')
                ->orderBy('id')
                ->get()
                ->toJson()
        );
    }

    public function test_routes_require_full_security(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_contains(
                $route->uri(),
                'admin/erp/action-center'
            ));

        $this->assertCount(3, $routes);

        foreach ($routes as $route) {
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
    }
}