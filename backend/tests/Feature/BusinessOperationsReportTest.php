<?php

namespace Tests\Feature;

use App\Modules\Inventory\Services\BusinessOperationsReport;
use App\Modules\Procurement\Services\ReceiptQualityReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class BusinessOperationsReportTest extends TestCase
{
    public function test_quality_uses_receipt_line_counts(): void
    {
        $report = app(ReceiptQualityReport::class)->inspect();

        $this->assertSame(
            'receipt_line_count',
            $report['basis']
        );

        $this->assertFalse(
            $report['quantity_weighted_rate_available']
        );

        $this->assertSame(
            array_sum($report['counts']),
            $report['total_lines']
        );
    }

    public function test_report_matches_posted_receipts(): void
    {
        $report = app(ReceiptQualityReport::class)->inspect();

        $expected = DB::table('goods_receipt_lines as l')
            ->join(
                'goods_receipts as r',
                'r.id',
                '=',
                'l.goods_receipt_id'
            )
            ->where('r.status', 'posted')
            ->count();

        $this->assertSame($expected, $report['total_lines']);
    }

    public function test_business_report_structure(): void
    {
        $report = app(BusinessOperationsReport::class)->inspect();

        $this->assertArrayHasKey('procurement', $report);
        $this->assertArrayHasKey('workforce', $report);
        $this->assertTrue($report['read_only']);
    }

    public function test_admin_report_requires_two_factor(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route) => str_ends_with(
                (string) $route->getName(),
                'admin.erp.business-operations'
            ));

        $this->assertNotNull($route);

        foreach ([
            'auth:web',
            'admin.2fa',
            'role:super_admin',
            'session.security',
            'account.active',
        ] as $middleware) {
            $this->assertContains(
                $middleware,
                $route->gatherMiddleware()
            );
        }
    }
}