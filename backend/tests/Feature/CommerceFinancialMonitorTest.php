<?php

namespace Tests\Feature;

use App\Modules\Commerce\Services\CommerceFinancialMonitor;
use App\Modules\Commerce\Services\CommerceFinancialReconciliation;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\TestCase;

class CommerceFinancialMonitorTest extends TestCase
{
    private function route()
    {
        return Route::getRoutes()->getByName(
            'api.v1.admin.finance.commerce-monitor'
        );
    }

    public function test_monitor_route_exists(): void
    {
        $this->assertNotNull($this->route());
    }

    public function test_monitor_requires_authentication(): void
    {
        $this->assertContains(
            'auth:web',
            $this->route()->gatherMiddleware()
        );
    }

    public function test_monitor_requires_super_admin(): void
    {
        $this->assertContains(
            'role:super_admin',
            $this->route()->gatherMiddleware()
        );
    }

    public function test_monitor_requires_two_factor(): void
    {
        $this->assertContains(
            'admin.2fa',
            $this->route()->gatherMiddleware()
        );
    }

    public function test_monitor_disables_sensitive_caching(): void
    {
        $this->assertContains(
            'sensitive.no-cache',
            $this->route()->gatherMiddleware()
        );
    }

    public function test_monitor_is_read_only(): void
    {
        $this->assertSame(
            ['GET', 'HEAD'],
            $this->route()->methods()
        );
    }

    public function test_monitor_command_is_registered(): void
    {
        $this->assertArrayHasKey(
            'khadra:commerce-monitor',
            Artisan::all()
        );
    }

    public function test_monitor_is_scheduled_hourly(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains(
                $event->command ?? '',
                'khadra:commerce-monitor'
            ))->values();

        $this->assertCount(1, $events);
        $this->assertSame('0 * * * *', $events[0]->expression);
        $this->assertTrue($events[0]->withoutOverlapping);
    }

    public function test_monitor_service_resolves(): void
    {
        $this->assertInstanceOf(
            CommerceFinancialMonitor::class,
            app(CommerceFinancialMonitor::class)
        );
    }

    public function test_monitor_reports_real_database_counts(): void
    {
        $expected = app(
            CommerceFinancialReconciliation::class
        )->inspect();

        $report = app(
            CommerceFinancialMonitor::class
        )->inspect();

        $this->assertSame(
            $expected['captured_payments'],
            $report['counts']['captured_payments']
        );

        $this->assertSame(
            $expected['refunded_returns'],
            $report['counts']['refunded_returns']
        );

        $this->assertSame(
            $expected['settlements'],
            $report['counts']['settlements']
        );

        $this->assertSame(
            $expected['journal_entries'],
            $report['counts']['journal_entries']
        );

        $this->assertSame(
            $expected['healthy'],
            $report['healthy']
        );
    }
}