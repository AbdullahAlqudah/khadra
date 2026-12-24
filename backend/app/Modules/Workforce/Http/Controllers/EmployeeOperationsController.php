<?php

namespace App\Modules\Workforce\Http\Controllers;

use App\Modules\Workforce\Enums\WorkLogStatus;
use App\Modules\Workforce\Models\Employee;
use App\Modules\Workforce\Services\AdminWorkLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EmployeeOperationsController
{
    private function employee(Request $request, bool $lock = false): Employee
    {
        $workspace = $request->attributes->get('workspace');
        $employee = Employee::query()
            ->where('public_id', $workspace['public_id'])
            ->whereHas('organizationMember', fn ($q) => $q
                ->where('user_id', $request->user()->id)
                ->where('status', 'active')->whereNull('left_at'))
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->first();
        abort_unless($employee, 404);
        abort_unless($employee->isOperational(), 403);
        return $employee;
    }

    public function index(Request $request)
    {
        $employee = $this->employee($request);
        $organization = $employee->organizationMember->organization_id;
        $members = DB::table('team_members as m')
            ->join('teams as t', 't.id', '=', 'm.team_id')
            ->join('departments as d', 'd.id', '=', 't.department_id')
            ->where('m.employee_id', $employee->id)
            ->where('d.organization_id', $organization)
            ->where('m.status', 'active')->where('t.status', 'active')
            ->whereDate('m.joined_at', '<=', today())
            ->where(fn ($q) => $q->whereNull('m.left_at')->orWhereDate('m.left_at', '>', today()));
        return response()->json(['data' => [
            'schedules' => $employee->schedules()->whereDate('work_date', '>=', today()->subDays(7))
                ->orderBy('work_date')->limit(60)->get(['work_date', 'scheduled_start_at', 'scheduled_end_at', 'schedule_type', 'status']),
            'attendance' => $employee->attendanceRecords()->orderByDesc('work_date')->orderByDesc('id')
                ->limit(30)->get(['public_id', 'work_date', 'check_in_at', 'check_out_at', 'worked_minutes', 'status']),
            'logs' => $employee->workLogs()->orderByDesc('started_at')->orderByDesc('id')
                ->limit(30)->get(['public_id', 'work_type', 'started_at', 'ended_at', 'break_minutes', 'worked_minutes', 'description', 'status']),
            'teams' => (clone $members)->orderBy('t.name_en')->limit(50)
                ->get(['t.public_id', 't.name_ar', 't.name_en', 'm.team_role']),
            'tasks' => DB::table('project_task_assignments as a')
                ->join('project_tasks as t', 't.id', '=', 'a.project_task_id')
                ->join('project_phases as ph', 'ph.id', '=', 't.project_phase_id')
                ->join('agricultural_projects as p', 'p.id', '=', 'ph.project_id')
                ->where('p.organization_id', $organization)
                ->whereIn('a.team_member_id', (clone $members)->select('m.id'))
                ->select('t.public_id', 't.title', 't.status', 't.due_on', 'p.name_ar', 'p.name_en')
                ->distinct()->orderBy('t.due_on')->limit(50)->get(),
        ]]);
    }

    public function submit(Request $request, AdminWorkLogService $logs)
    {
        $data = $request->validate([
            'started_at' => ['required', 'date'],
            'ended_at' => ['required', 'date', 'after:started_at'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'description' => ['required', 'string', 'max:5000'],
        ]);
        return DB::transaction(function () use ($request, $logs, $data) {
            $employee = $this->employee($request, true);
            $organization = $employee->organizationMember->organization;
            $start = Carbon::parse($data['started_at'], 'UTC')->utc();
            $end = Carbon::parse($data['ended_at'], 'UTC')->utc();
            abort_unless($end->lte(now()) && $start->gte($employee->hire_date)
                && $start->diffInMinutes($end) <= 1440
                && (int) $start->diffInMinutes($end) > (int) $data['break_minutes'], 422, 'Invalid work interval.');
            $overlap = $employee->workLogs()->where('status', '!=', 'rejected')
                ->where('started_at', '<', $end)
                ->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>', $start))
                ->lockForUpdate()->first();
            abort_if($overlap !== null, 409, 'A work log already overlaps this interval.');
            $record = $logs->saveDraft($organization, $employee, [
                ...$data, 'work_type' => 'general',
                'started_at' => $start->toIso8601String(), 'ended_at' => $end->toIso8601String(),
            ]);
            $record = $logs->transition($organization, $employee, $record->public_id,
                WorkLogStatus::Pending, $request->user()->id);
            return response()->json(['data' => ['public_id' => $record->public_id, 'status' => $record->status]], 201);
        }, 3);
    }
}
