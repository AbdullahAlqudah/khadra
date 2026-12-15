<?php

namespace Tests\Unit;

use App\Models\User;
use App\Modules\Reporting\Services\AdminDashboardAccess;
use App\Modules\Reporting\Services\AdminDashboardService;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class AdminDashboardRestrictedDataTest extends TestCase
{
    public function test_restricted_sections_do_not_query_database(): void
    {
        $actor = Mockery::mock(User::class);

        $actor->shouldReceive('hasAnyRole')
            ->andReturn(true);

        $actor->shouldReceive('can')
            ->with('dashboard.admin')
            ->andReturn(true);

        $access = Mockery::mock(AdminDashboardAccess::class);

        $access->shouldReceive('allows')
            ->times(7)
            ->andReturn(false);

        DB::shouldReceive('table')->never();

        $service = new AdminDashboardService($access);

        $result = $service->overview($actor);

        foreach (AdminDashboardAccess::SECTIONS as $section) {
            $this->assertSame(
                'restricted',
                $result['section_availability'][$section]
            );

            foreach ($result[$section] as $value) {
                $this->assertNull($value);
            }
        }

        $this->assertArrayHasKey('generated_at', $result);
    }
}