<?php

namespace Tests\Unit;

use App\Modules\Workforce\Services\WorkforceIntegrityRules;
use PHPUnit\Framework\TestCase;

final class WorkforceIntegrityRulesTest extends TestCase
{
    public function test_valid_closed_period(): void
    {
        $this->assertTrue(
            (new WorkforceIntegrityRules())->validPeriod(
                '2026-01-01',
                '2026-12-31'
            )
        );
    }

    public function test_open_period(): void
    {
        $this->assertTrue(
            (new WorkforceIntegrityRules())->validPeriod(
                '2026-01-01',
                null
            )
        );
    }

    public function test_reversed_period_is_invalid(): void
    {
        $this->assertFalse(
            (new WorkforceIntegrityRules())->validPeriod(
                '2026-12-31',
                '2026-01-01'
            )
        );
    }

    public function test_invalid_calendar_date(): void
    {
        $this->assertFalse(
            (new WorkforceIntegrityRules())->validDate(
                '2026-02-30'
            )
        );
    }

    public function test_leap_date(): void
    {
        $this->assertTrue(
            (new WorkforceIntegrityRules())->validDate(
                '2028-02-29'
            )
        );
    }

    public function test_adjacent_periods_do_not_overlap(): void
    {
        $this->assertFalse(
            (new WorkforceIntegrityRules())->overlaps(
                '2026-01-01',
                '2026-01-31',
                '2026-02-01',
                null
            )
        );
    }

    public function test_shared_end_date_overlaps(): void
    {
        $this->assertTrue(
            (new WorkforceIntegrityRules())->overlaps(
                '2026-01-01',
                '2026-01-31',
                '2026-01-31',
                null
            )
        );
    }

    public function test_open_periods_overlap(): void
    {
        $this->assertTrue(
            (new WorkforceIntegrityRules())->overlaps(
                '2026-01-01',
                null,
                '2026-12-01',
                null
            )
        );
    }

    public function test_invalid_period_throws(): void
    {
        $this->expectException(
            \InvalidArgumentException::class
        );

        (new WorkforceIntegrityRules())->overlaps(
            'invalid',
            null,
            '2026-01-01',
            null
        );
    }
}