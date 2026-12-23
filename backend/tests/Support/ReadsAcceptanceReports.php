<?php

namespace Tests\Support;

use App\Modules\Reporting\Services\OperationalActivityReport;

trait ReadsAcceptanceReports
{
    private ?array $acceptancePeriod = null;

    protected function acceptanceReport(string $scope): array
    {
        // Hold the same inclusive date window for every assertion in the test.
        $this->acceptancePeriod ??= [
            'from' => now('UTC')->subDay()->toDateString(),
            'to' => now('UTC')->toDateString(),
        ];
        $report = app(OperationalActivityReport::class)->build([
            ...$this->acceptancePeriod, 'scope' => $scope,
        ]);
        $this->assertTrue($report['read_only']);
        $this->assertCount(1, $report['sections']);
        $this->assertSame($scope, $report['sections'][0]['key']);
        return $report['sections'][0];
    }

    protected function acceptanceCount(array $section, string $group, string $key): int
    {
        $row = collect($section[$group])->firstWhere('key', $key);
        $this->assertNotNull($row, 'Missing report measurement: '.$key);
        $this->assertIsInt($row['count']);
        return $row['count'];
    }

    protected function assertAcceptanceDelta(array $before, array $after, string $group, string $key, int $delta): void
    {
        $this->assertSame(
            $this->acceptanceCount($before, $group, $key) + $delta,
            $this->acceptanceCount($after, $group, $key),
            'Unexpected report delta for '.$key
        );
    }
}
