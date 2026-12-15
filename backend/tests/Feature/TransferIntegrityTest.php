<?php

namespace Tests\Feature;

use App\Modules\Commerce\Payments\TransferIntegrityService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TransferIntegrityTest extends TestCase
{
    public function test_integrity_report_has_expected_sections(): void
    {
        $this->assertTrue(app()->environment('testing'));

        $report = app(TransferIntegrityService::class)->inspect();

        $this->assertArrayHasKey('healthy', $report);
        $this->assertArrayHasKey('violations', $report);
        $this->assertArrayHasKey('metrics', $report);
        $this->assertCount(8, $report['violations']);
        $this->assertFalse($report['financial_posting_enabled']);
    }

    public function test_report_health_matches_violation_counts(): void
    {
        $report = app(TransferIntegrityService::class)->inspect();

        $this->assertSame(
            array_sum($report['violations']) === 0,
            $report['healthy']
        );
    }

    public function test_audit_counts_match_database(): void
    {
        $report = app(TransferIntegrityService::class)->inspect();

        $this->assertSame(
            DB::table('payment_transfer_records')->count(),
            $report['metrics']['total_transfers']
        );

        $this->assertSame(
            DB::table('payment_transfer_reviews')->count(),
            $report['metrics']['total_reviews']
        );
    }

    public function test_audit_does_not_modify_transfer_records(): void
    {
        $before = DB::table('payment_transfer_records')
            ->orderBy('id')
            ->get()
            ->toJson();

        app(TransferIntegrityService::class)->inspect();

        $after = DB::table('payment_transfer_records')
            ->orderBy('id')
            ->get()
            ->toJson();

        $this->assertSame($before, $after);
    }

    public function test_audit_route_requires_full_admin_security(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route) => str_ends_with(
                $route->uri(),
                'admin/finance/transfer-integrity'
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

    public function test_audit_command_is_registered(): void
    {
        $this->assertArrayHasKey(
            'khadra:transfer-integrity',
            Artisan::all()
        );
    }
}