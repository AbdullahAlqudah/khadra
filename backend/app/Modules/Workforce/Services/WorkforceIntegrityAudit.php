<?php

namespace App\Modules\Workforce\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class WorkforceIntegrityAudit
{
    public function inspect(): array
    {
        return DB::transaction(function (): array {
            $violations = [];
            $counts = [];
            $skipped = [];

            $tables = [
                'employees',
                'departments',
                'positions',
                'employee_assignments',
                'employee_compensations',
                'employee_documents',
                'employee_schedules',
                'attendance_records',
                'shifts',
                'teams',
                'team_members',
                'work_logs',
            ];

            foreach ($tables as $table) {
                if (!Schema::hasTable($table)) {
                    $skipped[] = $table;
                    continue;
                }

                $counts[$table] = DB::table($table)->count();
            }

            foreach ([
                'employee_assignments',
                'employee_compensations',
                'employee_documents',
                'employee_schedules',
                'attendance_records',
                'work_logs',
            ] as $table) {
                if (
                    !Schema::hasTable('employees')
                    || !Schema::hasColumns($table, ['employee_id'])
                ) {
                    $skipped[] = "$table.employee_id";
                    continue;
                }

                $count = DB::table("$table as r")
                    ->leftJoin(
                        'employees as e',
                        'e.id',
                        '=',
                        'r.employee_id'
                    )
                    ->whereNotNull('r.employee_id')
                    ->whereNull('e.id')
                    ->count();

                if ($count > 0) {
                    $violations[] = [
                        'type' => 'orphan_employee_record',
                        'table' => $table,
                        'count' => $count,
                    ];
                }

                if (
                    Schema::hasColumn($table, 'organization_id')
                    && Schema::hasColumn(
                        'employees',
                        'organization_id'
                    )
                ) {
                    $count = DB::table("$table as r")
                        ->join(
                            'employees as e',
                            'e.id',
                            '=',
                            'r.employee_id'
                        )
                        ->whereColumn(
                            'r.organization_id',
                            '!=',
                            'e.organization_id'
                        )
                        ->count();

                    if ($count > 0) {
                        $violations[] = [
                            'type' => 'employee_scope_mismatch',
                            'table' => $table,
                            'count' => $count,
                        ];
                    }
                }
            }

            if (
                Schema::hasColumns(
                    'employee_compensations',
                    [
                        'effective_from',
                        'effective_until',
                        'base_amount',
                    ]
                )
            ) {
                $invalid = DB::table('employee_compensations')
                    ->where(function ($query) {
                        $query
                            ->where('base_amount', '<', 0)
                            ->orWhereNull('effective_from')
                            ->orWhereColumn(
                                'effective_until',
                                '<',
                                'effective_from'
                            );
                    })
                    ->count();

                if ($invalid > 0) {
                    $violations[] = [
                        'type' => 'invalid_compensation',
                        'count' => $invalid,
                    ];
                }
            } else {
                $skipped[] = 'compensation_period_validation';
            }

            return [
                'healthy' => $violations === [] && $skipped === [],
                'counts' => $counts,
                'violations' => $violations,
                'skipped' => $skipped,
                'checked_at' => now('UTC')->toISOString(),
            ];
        }, 3);
    }
}