<?php

namespace App\Modules\Sustainability\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SustainabilityReportService
{
    public function report(array $input): array
    {
        $data = Validator::make($input, [
            'organization_id' => 'required|integer|exists:organizations,id',
            'from' => 'required|date_format:Y-m-d',
            'to' => 'required|date_format:Y-m-d|after_or_equal:from',
        ])->validate();

        $totals = DB::table('sustainability_records as r')
            ->join('sustainability_metrics as m', 'm.id', '=', 'r.sustainability_metric_id')
            ->where('r.organization_id', $data['organization_id'])
            ->where('r.status', 'verified')
            ->whereBetween('r.recorded_on', [$data['from'], $data['to']])
            ->groupBy('m.id', 'm.name_ar', 'm.name_en', 'm.unit')
            ->select([
                'm.id',
                'm.name_ar',
                'm.name_en',
                'm.unit',
            ])
            ->selectRaw('SUM(r.value) as total, COUNT(*) as record_count')
            ->get();

        $targets = DB::table('sustainability_targets as t')
            ->join('sustainability_metrics as m', 'm.id', '=', 't.sustainability_metric_id')
            ->where('t.organization_id', $data['organization_id'])
            ->where('t.status', 'active')
            ->where('t.starts_on', '<=', $data['to'])
            ->where('t.ends_on', '>=', $data['from'])
            ->select('t.*', 'm.unit', 'm.direction', 'm.name_ar', 'm.name_en')
            ->paginate(25);

        $targets->through(function ($target) {
            $records = DB::table('sustainability_records')
                ->where('organization_id', $target->organization_id)
                ->where('sustainability_metric_id', $target->sustainability_metric_id)
                ->where('status', 'verified')
                ->whereBetween('recorded_on', [
                    $target->starts_on,
                    $target->ends_on,
                ]);

            $count = (clone $records)->count();

            $actual = (string) $records->sum('value');

            $target->actual_value = $actual;
            $target->record_count = $count;

            $target->assessment = self::assess(
                $target->direction,
                (float) $actual,
                (float) $target->target_value,
                $count,
                today()->toDateString() > $target->ends_on
            );

            return $target;
        });

        return [
            'totals' => $totals,
            'targets' => $targets,
            'basis' => 'verified_records_only',
        ];
    }

    public static function assess(
        string $direction,
        float $actual,
        float $target,
        int $count,
        bool $periodEnded
    ): string {
        if ($count === 0) {
            return 'no_data';
        }

        if ($direction === 'at_most') {
            if ($actual > $target) {
                return 'exceeded';
            }

            return $periodEnded ? 'within_limit' : 'in_progress';
        }

        if ($direction === 'at_least') {
            if ($actual >= $target) {
                return 'achieved';
            }

            return $periodEnded ? 'not_achieved' : 'in_progress';
        }

        return 'unknown';
    }
}