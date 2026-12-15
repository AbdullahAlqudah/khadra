<?php

namespace App\Modules\Workforce\Services;

use Illuminate\Support\Facades\DB;

final class WorkforceOperationalMonitor
{
    public function __construct(
        private WorkforceIntegrityAudit $audit
    ) {}

    public function inspect(): array
    {
        return DB::transaction(function (): array {
            $report = $this->audit->inspect();

            $overlaps = DB::table(
                'employee_compensations as a'
            )
                ->join(
                    'employee_compensations as b',
                    function ($join) {
                        $join
                            ->on(
                                'a.employee_id',
                                '=',
                                'b.employee_id'
                            )
                            ->on(
                                'a.compensation_type',
                                '=',
                                'b.compensation_type'
                            )
                            ->on('a.id', '<', 'b.id');
                    }
                )
                ->whereRaw(
                    "a.effective_from <= COALESCE(
                        b.effective_until, '9999-12-31'
                    )"
                )
                ->whereRaw(
                    "b.effective_from <= COALESCE(
                        a.effective_until, '9999-12-31'
                    )"
                )
                ->count();

            if ($overlaps > 0) {
                $report['violations'][] = [
                    'type' => 'overlapping_compensation_pairs',
                    'count' => $overlaps,
                ];
            }

            $report['metrics'] = [
                'pending_compensations' =>
                    DB::table('employee_compensations')
                        ->whereNull('approved_by_user_id')
                        ->count(),

                'pending_attendance' =>
                    DB::table('attendance_records')
                        ->where('status', 'pending')
                        ->count(),

                'open_attendance' =>
                    DB::table('attendance_records')
                        ->where('status', 'pending')
                        ->whereNotNull('check_in_at')
                        ->whereNull('check_out_at')
                        ->count(),

                'draft_work_logs' =>
                    DB::table('work_logs')
                        ->where('status', 'draft')
                        ->count(),
            ];

            $report['healthy'] =
                $report['violations'] === []
                && $report['skipped'] === [];

            return $report;
        }, 3);
    }
}