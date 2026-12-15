<?php

namespace Tests\Unit;

use App\Modules\Recommendations\Services\PlantCompatibilityEngine;
use PHPUnit\Framework\TestCase;

class PlantCompatibilityIntegrityTest extends TestCase
{
    private function profile(array $overrides = []): object
    {
        return (object) array_merge([
            'temperature_min_c' => 15,
            'temperature_max_c' => 30,
            'soil_ph_min' => 6,
            'soil_ph_max' => 7,
            'sunlight_hours_min' => 4,
            'sunlight_hours_max' => 8,
            'humidity_min_percent' => 40,
            'humidity_max_percent' => 70,
        ], $overrides);
    }

    public function test_all_matching_conditions(): void
    {
        $result = (new PlantCompatibilityEngine())->evaluate([
            'temperature_c' => 20,
            'soil_ph' => 6.5,
            'sunlight_hours' => 6,
            'humidity_percent' => 55,
        ], $this->profile());

        $this->assertEquals(100, $result['score']);
        $this->assertEquals(100, $result['coverage']);
        $this->assertEquals(100, $result['input_completeness']);
        $this->assertSame(4, $result['evaluated_metrics']);
    }

    public function test_missing_conditions_are_not_assumed(): void
    {
        $result = (new PlantCompatibilityEngine())->evaluate([
            'temperature_c' => 20,
        ], $this->profile());

        $this->assertEquals(100, $result['score']);
        $this->assertEquals(25, $result['input_completeness']);
        $this->assertSame(1, $result['evaluated_metrics']);
    }

    public function test_missing_profile_reduces_coverage(): void
    {
        $result = (new PlantCompatibilityEngine())->evaluate([
            'temperature_c' => 20,
            'soil_ph' => 6.5,
        ], $this->profile([
            'soil_ph_min' => null,
        ]));

        $this->assertEquals(100, $result['score']);
        $this->assertEquals(58.3, $result['coverage']);
        $this->assertSame('unknown', $result['checks']['soil_ph']['status']);
    }

    public function test_reversed_range_is_unknown(): void
    {
        $result = (new PlantCompatibilityEngine())->evaluate([
            'temperature_c' => 20,
        ], $this->profile([
            'temperature_min_c' => 30,
            'temperature_max_c' => 15,
        ]));

        $this->assertNull($result['score']);

        $this->assertSame(
            'invalid_profile_range',
            $result['checks']['temperature_c']['reason']
        );
    }

    public function test_invalid_values_are_not_coerced_to_zero(): void
    {
        $engine = new PlantCompatibilityEngine();

        foreach (['unknown', '', true, [], INF, NAN] as $value) {
            $result = $engine->evaluate([
                'soil_ph' => $value,
            ], $this->profile());

            $this->assertNull($result['score']);
            $this->assertSame(
                'unknown',
                $result['checks']['soil_ph']['status']
            );
        }
    }

    public function test_invalid_ph_is_rejected(): void
    {
        $result = (new PlantCompatibilityEngine())->evaluate([
            'soil_ph' => 15,
        ], $this->profile());

        $this->assertNull($result['score']);
    }

    public function test_outside_range_is_not_unknown(): void
    {
        $result = (new PlantCompatibilityEngine())->evaluate([
            'temperature_c' => 40,
        ], $this->profile());

        $this->assertEquals(0, $result['score']);

        $this->assertSame(
            'outside_range',
            $result['checks']['temperature_c']['status']
        );
    }

    public function test_numeric_database_strings_are_supported(): void
    {
        $result = (new PlantCompatibilityEngine())->evaluate([
            'soil_ph' => '6.5',
        ], $this->profile([
            'soil_ph_min' => '6.00',
            'soil_ph_max' => '7.00',
        ]));

        $this->assertEquals(100, $result['score']);
    }

    public function test_normal_season_boundaries(): void
    {
        $engine = new PlantCompatibilityEngine();

        $this->assertTrue($engine->monthInSeason(3, 3, 6));
        $this->assertTrue($engine->monthInSeason(6, 3, 6));
        $this->assertFalse($engine->monthInSeason(7, 3, 6));
    }

    public function test_cross_year_season(): void
    {
        $engine = new PlantCompatibilityEngine();

        $this->assertTrue($engine->monthInSeason(11, 10, 2));
        $this->assertTrue($engine->monthInSeason(1, 10, 2));
        $this->assertFalse($engine->monthInSeason(6, 10, 2));
    }

    public function test_invalid_months_are_rejected(): void
    {
        $engine = new PlantCompatibilityEngine();

        $this->assertFalse($engine->monthInSeason(0, 1, 12));
        $this->assertFalse($engine->monthInSeason(13, 1, 12));
        $this->assertFalse($engine->monthInSeason(6, 0, 12));
        $this->assertFalse($engine->monthInSeason(6, 1, 13));
    }
}