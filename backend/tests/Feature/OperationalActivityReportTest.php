<?php

namespace Tests\Feature;

use App\Modules\Reporting\Services\OperationalActivityReport;
use App\Modules\Reporting\Services\ReportWindow;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesBusinessTestData;
use Tests\TestCase;

final class OperationalActivityReportTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesBusinessTestData;

    private function input(int $days = 3, string $scope = 'all'): array
    {
        $through = CarbonImmutable::now('UTC')->startOfDay()->subDays(2);
        return [
            'from' => $through->subDays($days - 1)->toDateString(),
            'to' => $through->toDateString(),
            'scope' => $scope,
        ];
    }

    private function metric(array $report, string $section, string $key): array
    {
        $row = collect($report['sections'])->firstWhere('key', $section);
        return collect($row['metrics'])->firstWhere('key', $key);
    }

    private function queue(array $report, string $section, string $key): int
    {
        $row = collect($report['sections'])->firstWhere('key', $section);
        return collect($row['queues'])->firstWhere('key', $key)['count'];
    }

    public function test_period_is_inclusive_with_equal_non_overlapping_comparison(): void
    {
        $window = ReportWindow::fromInput([
            'from' => '2024-02-28', 'to' => '2024-03-01', 'scope' => 'commerce',
        ]);
        $data = $window->describe();
        $this->assertSame(3, $data['days']);
        $this->assertSame(['2024-02-28', '2024-02-29', '2024-03-01'], $data['dates']);
        $this->assertSame(['2024-02-25', '2024-02-26', '2024-02-27'], $data['previous_dates']);
        $this->assertSame('2024-03-02 00:00:00', $window->until->toDateTimeString());
        $this->assertSame('UTC', $data['timezone']);
        $this->assertSame(92, ReportWindow::fromInput($this->input(92))->days);
    }

    public function test_date_range_over_limit_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        ReportWindow::fromInput($this->input(93));
    }

    public function test_invalid_scope_and_future_dates_are_rejected(): void
    {
        foreach ([
            [...$this->input(), 'scope' => 'users;drop table'],
            [...$this->input(), 'to' => CarbonImmutable::now('UTC')->addDay()->toDateString()],
            [...$this->input(), 'from' => '2026-02-30', 'to' => '2026-03-01'],
        ] as $input) {
            try {
                ReportWindow::fromInput($input);
                $this->fail('Invalid report filter was accepted.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
    }

    public function test_all_sections_have_consistent_totals_and_daily_counts(): void
    {
        $service = app(OperationalActivityReport::class);
        $before = DB::table('support_tickets')->count();
        $report = $service->build($this->input());
        $this->assertTrue($report['read_only']);
        $this->assertSame(['commerce', 'supply', 'services', 'after_sales', 'digital'], array_column($report['sections'], 'key'));
        $this->assertCount(3, $report['period']['dates']);
        $this->assertCount(3, $report['period']['previous_dates']);
        foreach ($report['sections'] as $section) {
            $this->assertNotEmpty($section['metrics']);
            $this->assertNotEmpty($section['queues']);
            foreach ($section['metrics'] as $metric) {
                $this->assertCount(3, $metric['daily']);
                $this->assertCount(3, $metric['previous_daily']);
                $this->assertSame(array_sum($metric['daily']), $metric['count']);
                $this->assertSame(array_sum($metric['previous_daily']), $metric['previous_count']);
                $this->assertSame($metric['count'] - $metric['previous_count'], $metric['change']);
                foreach ([...$metric['daily'], ...$metric['previous_daily']] as $count) {
                    $this->assertIsInt($count);
                    $this->assertGreaterThanOrEqual(0, $count);
                }
            }
        }
        $this->assertSame($before, DB::table('support_tickets')->count());
    }

    public function test_actual_ticket_events_respect_boundaries_and_current_queue_is_not_period_filtered(): void
    {
        $service = app(OperationalActivityReport::class);
        $input = $this->input(3, 'after_sales');
        $window = ReportWindow::fromInput($input);
        $before = $service->build($input);
        $this->assertCount(1, $before['sections']);
        $user = $this->createTestUser();

        $rows = [
            [$window->previousFrom, 'open', null],
            [$window->from, 'open', null],
            [$window->through->endOfDay(), 'closed', $window->through->endOfDay()],
            [$window->until, 'open', null],
            [$window->previousFrom->subSecond(), 'open', null],
        ];
        foreach ($rows as [$at, $status, $closed]) {
            DB::table('support_tickets')->insert([
                'public_id' => (string) Str::ulid(), 'user_id' => $user->id,
                'category' => 'other', 'subject' => 'Private report fixture subject',
                'priority' => 'normal', 'status' => $status,
                'request_key' => (string) Str::uuid(), 'closed_at' => $closed?->toDateTimeString(),
                'created_at' => $at->toDateTimeString(), 'updated_at' => $at->toDateTimeString(),
            ]);
        }
        $after = $service->build($input);
        $old = $this->metric($before, 'after_sales', 'tickets_created');
        $new = $this->metric($after, 'after_sales', 'tickets_created');
        $this->assertSame($old['count'] + 2, $new['count']);
        $this->assertSame($old['previous_count'] + 1, $new['previous_count']);
        $this->assertSame($old['daily'][0] + 1, $new['daily'][0]);
        $this->assertSame($old['daily'][1], $new['daily'][1]);
        $this->assertSame($old['daily'][2] + 1, $new['daily'][2]);
        $this->assertSame($old['previous_daily'][0] + 1, $new['previous_daily'][0]);
        $this->assertSame(
            $this->metric($before, 'after_sales', 'tickets_closed')['count'] + 1,
            $this->metric($after, 'after_sales', 'tickets_closed')['count']
        );
        $this->assertSame($this->queue($before, 'after_sales', 'open_tickets') + 4, $this->queue($after, 'after_sales', 'open_tickets'));
        $this->assertStringNotContainsString('Private report fixture subject', json_encode($after, JSON_THROW_ON_ERROR));
    }

    public function test_operational_report_route_is_read_only_and_requires_admin_security(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.admin.reports.operational-activity');
        $this->assertNotNull($route);
        $this->assertSame('api/v1/admin/reports/operational-activity', $route->uri());
        $this->assertEmpty(array_diff($route->methods(), ['GET', 'HEAD']));
        foreach (['stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security', 'account.active',
            'admin.2fa', 'role:super_admin', 'permission:dashboard.admin'] as $middleware) {
            $this->assertContains($middleware, $route->gatherMiddleware());
        }
        $this->getJson('/api/v1/admin/reports/operational-activity')->assertUnauthorized();
    }
}
