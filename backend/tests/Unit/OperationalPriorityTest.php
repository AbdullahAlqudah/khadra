<?php

namespace Tests\Unit;

use App\Modules\Inventory\Services\OperationalPriorityPolicy;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class OperationalPriorityTest extends TestCase
{
    public function test_zero_findings_are_clear(): void
    {
        $this->assertSame(
            'clear',
            (new OperationalPriorityPolicy())
                ->priority(0, 'critical')
        );
    }

    public function test_critical_finding(): void
    {
        $this->assertSame(
            'critical',
            (new OperationalPriorityPolicy())
                ->priority(1, 'critical')
        );
    }

    public function test_warning_finding(): void
    {
        $this->assertSame(
            'warning',
            (new OperationalPriorityPolicy())
                ->priority(5, 'warning')
        );
    }

    public function test_information_finding(): void
    {
        $this->assertSame(
            'information',
            (new OperationalPriorityPolicy())
                ->priority(10, 'information')
        );
    }

    public function test_negative_count_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new OperationalPriorityPolicy())
            ->priority(-1, 'critical');
    }

    public function test_invalid_severity_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new OperationalPriorityPolicy())
            ->priority(1, 'unknown');
    }

    public function test_summary_counts_finding_types(): void
    {
        $summary = (new OperationalPriorityPolicy())
            ->summarize([
                ['count' => 5, 'severity' => 'critical'],
                ['count' => 10, 'severity' => 'warning'],
                ['count' => 0, 'severity' => 'critical'],
                ['count' => 3, 'severity' => 'information'],
            ]);

        $this->assertSame([
            'critical' => 1,
            'warning' => 1,
            'information' => 1,
            'clear' => 1,
        ], $summary);
    }
}