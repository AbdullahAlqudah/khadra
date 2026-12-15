<?php

namespace App\Shared\Services\Authorization;

use App\Models\User;
use App\Shared\Enums\Authorization\WorkspaceType;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class EmployeeWorkspaceService
{
    public function discover(User $actor): array
    {
        if (
            !$actor->isActive()
            || $actor->email_verified_at === null
            || !$actor->can('dashboard.employee')
        ) {
            return [];
        }

        $employees = DB::table('employees as employees')
            ->join(
                'organization_members as members',
                'members.id',
                '=',
                'employees.organization_member_id'
            )
            ->join(
                'organizations',
                'organizations.id',
                '=',
                'members.organization_id'
            )
            ->where('members.user_id', $actor->id)
            ->where('members.status', 'active')
            ->whereNull('members.left_at')
            ->where('employees.status', 'active')
            ->whereNull('employees.termination_date')
            ->where('organizations.status', 'active')
            ->whereNull('organizations.deleted_at')
            ->where(
                'organizations.public_id',
                '01KHADRA000000000000000001'
            )
            ->where(
                'employees.hire_date',
                '<=',
                now()->toDateString()
            )
            ->select([
                'employees.id',
                'employees.public_id',
                'employees.employee_number',
                'employees.employment_type',
                'employees.status',
                'organizations.public_id as organization_public_id',
                'organizations.legal_name',
                'members.membership_role',
            ])
            ->orderBy('employees.id')
            ->get();

        $workspaces = [];

        foreach ($employees as $employee) {
            $assignments = $this->assignments($employee->id);

            $workspaces[] = [
                'key' => 'employee:' . $employee->public_id,

                'type' => WorkspaceType::Employee->value,

                'label_ar' =>
                    WorkspaceType::Employee->labelAr(),

                'label_en' =>
                    WorkspaceType::Employee->labelEn(),

                'public_id' => $employee->public_id,

                'reference_number' =>
                    $employee->employee_number,

                'owner_type' => 'organization',

                'name' => $employee->legal_name,

                'organization_public_id' =>
                    $employee->organization_public_id,

                'membership_role' =>
                    $employee->membership_role,

                'employment_type' =>
                    $employee->employment_type,

                'status' => $employee->status,

                'operational' => count($assignments) > 0,

                'assignments' => $assignments,

                'activities' => [],
            ];
        }

        return $workspaces;
    }

    private function assignments(int $employeeId): array
    {
        return DB::table('employee_assignments')
            ->where('employee_id', $employeeId)
            ->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where(function (Builder $query): void {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            })
            ->select([
                'position_id',
                'branch_id',
                'is_primary',
                'starts_at',
                'ends_at',
            ])
            ->orderByDesc('is_primary')
            ->get()
            ->map(function (object $assignment): array {
                return [
                    'position_id' => $assignment->position_id,
                    'branch_id' => $assignment->branch_id,
                    'is_primary' =>
                        (bool) $assignment->is_primary,
                    'starts_at' => $assignment->starts_at,
                    'ends_at' => $assignment->ends_at,
                ];
            })
            ->all();
    }
}