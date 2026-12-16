<?php

namespace Tests\Feature;

use App\Modules\Commerce\Services\CommerceFinancialReconciliation;
use App\Modules\Commerce\Services\MarketplaceJournalService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CommerceFinancialReconciliationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('testing', app()->environment());
        $this->assertSame('mysql', DB::connection()->getDriverName());

        $this->assertSame(
            'khadra_testing_wamp_20261216_141205',
            DB::selectOne('SELECT DATABASE() AS db')->db
        );
    }

    public function test_command_is_registered(): void
    {
        $this->assertArrayHasKey(
            'khadra:commerce-reconcile',
            Artisan::all()
        );
    }

    public function test_reconciliation_service_is_resolvable(): void
    {
        $this->assertInstanceOf(
            CommerceFinancialReconciliation::class,
            app(CommerceFinancialReconciliation::class)
        );
    }

    public function test_report_contains_financial_sections(): void
    {
        $report = app(CommerceFinancialReconciliation::class)->inspect();

        foreach ([
            'healthy',
            'captured_payments',
            'refunded_returns',
            'settlements',
            'journal_entries',
            'journal',
            'violations',
            'checked_at',
        ] as $key) {
            $this->assertArrayHasKey($key, $report);
        }

        $this->assertIsBool($report['healthy']);
        $this->assertIsArray($report['violations']);
    }

    public function test_report_health_matches_violations(): void
    {
        $report = app(CommerceFinancialReconciliation::class)->inspect();

        $this->assertSame(
            $report['violations'] === [],
            $report['healthy']
        );
    }

    public function test_reconciliation_does_not_change_financial_records(): void
    {
        $tables = [
            'marketplace_payment_attempts',
            'marketplace_returns',
            'marketplace_settlements',
            'marketplace_journal_entries',
            'marketplace_journal_lines',
        ];

        $before = [];

        foreach ($tables as $table) {
            $before[$table] = DB::table($table)
                ->orderBy('id')->get()->toJson();
        }

        app(CommerceFinancialReconciliation::class)->inspect();

        foreach ($tables as $table) {
            $this->assertSame(
                $before[$table],
                DB::table($table)->orderBy('id')->get()->toJson()
            );
        }
    }

    public function test_existing_journal_reconciliation_is_reused(): void
    {
        $expected = app(MarketplaceJournalService::class)->reconcile(false);

        $actual = app(CommerceFinancialReconciliation::class)->inspect();

        $this->assertSame($expected, $actual['journal']);
    }

    public function test_report_counts_match_database(): void
    {
        $report = app(CommerceFinancialReconciliation::class)->inspect();

        $this->assertSame(
            DB::table('marketplace_payment_attempts')
                ->where('status', 'captured')->count(),
            $report['captured_payments']
        );

        $this->assertSame(
            DB::table('marketplace_returns')
                ->where('status', 'refunded')->count(),
            $report['refunded_returns']
        );

        $this->assertSame(
            DB::table('marketplace_settlements')->count(),
            $report['settlements']
        );
    }
}