<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class HealthApiTest extends TestCase
{
    public function test_health_api_returns_operational_status(): void
    {
        DB::shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andReturn([(object) ['1' => 1]]);

        $response = $this->getJson('/api/v1/health');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.api_version', 'v1')
            ->assertJsonPath('data.status', 'operational')
            ->assertJsonPath('data.database', 'connected');
    }

    public function test_health_api_returns_degraded_status_when_database_is_unavailable(): void
    {
        DB::shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andThrow(
                new RuntimeException('Database unavailable')
            );

        $response = $this->getJson('/api/v1/health');

        $response
            ->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('data.status', 'degraded')
            ->assertJsonPath('data.database', 'unavailable');
    }
}