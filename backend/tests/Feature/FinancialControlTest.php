<?php

namespace Tests\Feature;

use App\Modules\Finance\Services\FinancialControlService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class FinancialControlTest extends TestCase
{
    public function test_marketplace_report_is_read_only(): void
    {
        $before = DB::table('marketplace_settlements')->count();

        $report = app(FinancialControlService::class)
            ->marketplace();

        $this->assertFalse($report['financial_posting_enabled']);
        $this->assertArrayHasKey('documents', $report);
        $this->assertArrayHasKey('settlements', $report);
        $this->assertArrayHasKey('queues', $report);

        $this->assertSame(
            $before,
            DB::table('marketplace_settlements')->count()
        );
    }

    public function test_procurement_report_never_combines_currencies(): void
    {
        $report = app(FinancialControlService::class)
            ->procurement(null, null, 'all', 1);

        $this->assertFalse($report['financial_posting_enabled']);

        $this->assertSame(
            'payable_creation_date',
            $report['aging_basis']
        );

        $currencies = $report['summary']
            ->map(fn ($row) => $row->currency.':'.$row->decimal_places);

        $this->assertSame(
            $currencies->count(),
            $currencies->unique()->count()
        );

        foreach ($report['summary'] as $row) {
            $this->assertIsString($row->outstanding_minor);
            $this->assertIsString($row->pending_minor);
        }
    }

    public function test_financial_control_routes_preserve_security(): void
    {
        foreach (['marketplace', 'procurement'] as $name) {
            $route = Route::getRoutes()->getByName(
                'api.v1.admin.finance.control.'.$name
            );

            $this->assertNotNull($route);

            foreach ([
                'auth:web',
                'stateful.session',
                'session.security',
                'account.active',
                'admin.2fa',
                'role:super_admin',
                'permission:finance.view',
                'sensitive.no-cache',
            ] as $middleware) {
                $this->assertContains(
                    $middleware,
                    $route->gatherMiddleware()
                );
            }

            if ($name === 'procurement') {
                foreach ([
                    'permission:procurement.view',
                    'permission:procurement.approve',
                    'permission:organizations.view',
                ] as $middleware) {
                    $this->assertContains(
                        $middleware,
                        $route->gatherMiddleware()
                    );
                }
            }

            $this->assertContains('GET', $route->methods());
            $this->assertNotContains('POST', $route->methods());
        }
    }

    public function test_guests_cannot_access_financial_reports(): void
    {
        $this->getJson(
            '/api/v1/admin/finance/control/marketplace'
        )->assertUnauthorized();

        $this->getJson(
            '/api/v1/admin/finance/control/procurement'
        )->assertUnauthorized();
    }
}