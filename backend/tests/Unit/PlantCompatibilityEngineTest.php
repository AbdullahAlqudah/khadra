<?php

namespace Tests\Unit;

use App\Modules\Recommendations\Services\PlantCompatibilityEngine;
use PHPUnit\Framework\TestCase;

class PlantCompatibilityEngineTest extends TestCase
{
    public function test_matching_conditions(): void
    {
        $engine = new PlantCompatibilityEngine();

        $result = $engine->evaluate([
            'temperature_c' => 24,
            'soil_ph' => 6.5,
        ], (object) [
            'temperature_min_c' => 20,
            'temperature_max_c' => 30,
            'soil_ph_min' => 6,
            'soil_ph_max' => 7,
        ]);

        $this->assertEquals(100, $result['score']);
        $this->assertEquals(100, $result['coverage']);
        $this->assertSame(2, $result['evaluated_metrics']);
    }

    public function test_outside_range_reduces_score(): void
    {
        $engine = new PlantCompatibilityEngine();

        $result = $engine->evaluate([
            'temperature_c' => 40,
            'soil_ph' => 6.5,
        ], (object) [
            'temperature_min_c' => 20,
            'temperature_max_c' => 30,
            'soil_ph_min' => 6,
            'soil_ph_max' => 7,
        ]);

        $this->assertEquals(41.7, $result['score']);
        $this->assertSame(
            'outside_range',
            $result['checks']['temperature_c']['status']
        );
    }

    public function test_missing_information_reduces_coverage(): void
    {
        $engine = new PlantCompatibilityEngine();

        $result = $engine->evaluate([
            'temperature_c' => 24,
            'soil_ph' => 6.5,
        ], (object) [
            'temperature_min_c' => 20,
            'temperature_max_c' => 30,
        ]);

        $this->assertEquals(100, $result['score']);
        $this->assertEquals(58.3, $result['coverage']);
        $this->assertSame('unknown', $result['checks']['soil_ph']['status']);
    }

    public function test_no_measurements_have_no_score(): void
    {
        $result = (new PlantCompatibilityEngine())->evaluate(
            [],
            (object) []
        );

        $this->assertNull($result['score']);
        $this->assertEquals(0, $result['coverage']);
    }

    public function test_season_crossing_calendar_year(): void
    {
        $engine = new PlantCompatibilityEngine();

        $this->assertTrue($engine->monthInSeason(12, 10, 2));
        $this->assertTrue($engine->monthInSeason(1, 10, 2));
        $this->assertFalse($engine->monthInSeason(6, 10, 2));
    }

    public function test_normal_season(): void
    {
        $engine = new PlantCompatibilityEngine();

        $this->assertTrue($engine->monthInSeason(4, 3, 6));
        $this->assertFalse($engine->monthInSeason(9, 3, 6));
    }
}