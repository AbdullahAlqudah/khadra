<?php

namespace Tests\Unit;

use App\Modules\Content\Services\PlatformResources;
use App\Modules\Sustainability\Services\SustainabilityReportService as Report;
use PHPUnit\Framework\TestCase;

class PlatformManagementTest extends TestCase
{
    public function test_draft_content_can_be_published(): void
    {
        $this->assertTrue(
            PlatformResources::allows('entries', 'draft', 'published')
        );
    }

    public function test_archived_content_cannot_skip_draft(): void
    {
        $this->assertFalse(
            PlatformResources::allows('entries', 'archived', 'published')
        );
    }

    public function test_verified_record_cannot_be_rejected(): void
    {
        $this->assertFalse(
            PlatformResources::allows('records', 'verified', 'rejected')
        );
    }

    public function test_initiative_cannot_skip_activation(): void
    {
        $this->assertFalse(
            PlatformResources::allows('initiatives', 'draft', 'completed')
        );
    }

    public function test_no_data_does_not_mean_success(): void
    {
        $this->assertSame(
            'no_data',
            Report::assess('at_most', 0, 100, 0, true)
        );
    }

    public function test_consumption_limit_exceeded(): void
    {
        $this->assertSame(
            'exceeded',
            Report::assess('at_most', 110, 100, 10, false)
        );
    }

    public function test_open_consumption_period_is_not_final(): void
    {
        $this->assertSame(
            'in_progress',
            Report::assess('at_most', 80, 100, 10, false)
        );
    }

    public function test_minimum_target_achieved(): void
    {
        $this->assertSame(
            'achieved',
            Report::assess('at_least', 100, 100, 10, false)
        );
    }

    public function test_minimum_target_not_achieved(): void
    {
        $this->assertSame(
            'not_achieved',
            Report::assess('at_least', 80, 100, 10, true)
        );
    }

    public function test_internal_records_are_not_public_content(): void
    {
        $this->assertNotContains('records', PlatformResources::CONTENT);
        $this->assertNotContains('partnerships', PlatformResources::CONTENT);
    }
}