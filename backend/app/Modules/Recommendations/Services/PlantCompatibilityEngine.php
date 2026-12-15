<?php

namespace App\Modules\Recommendations\Services;

class PlantCompatibilityEngine
{
    public const VERSION = '1.1.0';

    private const METRICS = [
        'temperature_c' => [
            'temperature_min_c',
            'temperature_max_c',
            35,
            -80,
            80,
        ],

        'soil_ph' => [
            'soil_ph_min',
            'soil_ph_max',
            25,
            0,
            14,
        ],

        'sunlight_hours' => [
            'sunlight_hours_min',
            'sunlight_hours_max',
            25,
            0,
            24,
        ],

        'humidity_percent' => [
            'humidity_min_percent',
            'humidity_max_percent',
            15,
            0,
            100,
        ],
    ];

    private function numericValue(mixed $value): ?float
    {
        if (
            ! is_int($value) &&
            ! is_float($value) &&
            ! is_string($value)
        ) {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        return is_finite($number) ? $number : null;
    }

    public function evaluate(
        array $input,
        object $profile
    ): array {
        $matchedWeight = 0;
        $evaluatedWeight = 0;
        $inputWeight = 0;

        $checks = [];

        foreach (
            self::METRICS as $key =>
            [$minKey, $maxKey, $weight, $domainMin, $domainMax]
        ) {
            $raw = $input[$key] ?? null;

            if ($raw === null) {
                continue;
            }

            $inputWeight += $weight;

            $value = $this->numericValue($raw);
            $min = $this->numericValue($profile->{$minKey} ?? null);
            $max = $this->numericValue($profile->{$maxKey} ?? null);

            if (
                $value === null ||
                $value < $domainMin ||
                $value > $domainMax
            ) {
                $checks[$key] = [
                    'status' => 'unknown',
                    'reason' => 'invalid_input',
                    'input' => null,
                    'min' => $min,
                    'max' => $max,
                ];

                continue;
            }

            if ($min === null || $max === null) {
                $checks[$key] = [
                    'status' => 'unknown',
                    'reason' => 'missing_or_invalid_profile',
                    'input' => $value,
                    'min' => $min,
                    'max' => $max,
                ];

                continue;
            }

            if (
                $min > $max ||
                $min < $domainMin ||
                $max > $domainMax
            ) {
                $checks[$key] = [
                    'status' => 'unknown',
                    'reason' => 'invalid_profile_range',
                    'input' => $value,
                    'min' => $min,
                    'max' => $max,
                ];

                continue;
            }

            $matches = $value >= $min && $value <= $max;

            $evaluatedWeight += $weight;

            if ($matches) {
                $matchedWeight += $weight;
            }

            $checks[$key] = [
                'status' => $matches
                    ? 'compatible'
                    : 'outside_range',

                'input' => $value,
                'min' => $min,
                'max' => $max,
            ];
        }

        $score = $evaluatedWeight > 0
            ? round(100 * $matchedWeight / $evaluatedWeight, 1)
            : null;

        $coverage = $inputWeight > 0
            ? round(100 * $evaluatedWeight / $inputWeight, 1)
            : 0;

        $evaluatedMetrics = count(array_filter(
            $checks,
            fn ($check) => $check['status'] !== 'unknown'
        ));

        return [
            'score' => $score,
            'coverage' => $coverage,
            'evaluated_metrics' => $evaluatedMetrics,
            'provided_metrics' => count($checks),
            'supported_metrics' => count(self::METRICS),
            'input_completeness' => round(
                100 * count($checks) / count(self::METRICS),
                1
            ),
            'checks' => $checks,
        ];
    }

    public function monthInSeason(
        int $month,
        int $start,
        int $end
    ): bool {
        foreach ([$month, $start, $end] as $value) {
            if ($value < 1 || $value > 12) {
                return false;
            }
        }

        if ($start <= $end) {
            return $month >= $start && $month <= $end;
        }

        return $month >= $start || $month <= $end;
    }
}