<?php

namespace App\Modules\Workforce\Services;

use App\Modules\Organizations\Models\Branch;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Workforce\Models\Department;
use App\Modules\Workforce\Models\Employee;
use App\Modules\Workforce\Models\Team;
use App\Modules\Workforce\Models\TeamMember;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminTeamService
{
    public function teams(Organization $organization): Builder
    {
        return Team::query()->whereHas('department', fn (Builder $query) => $query
            ->where('organization_id', $organization->id));
    }

    public function store(Organization $organization, array $data): Team
    {
        return DB::transaction(function () use ($organization, $data) {
            $department = Department::query()
                ->where('organization_id', $organization->id)
                ->where('public_id', $data['department_public_id'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->firstOrFail();

            $branchId = null;
            if (!empty($data['branch_public_id'])) {
                $branchId = Branch::query()
                    ->where('organization_id', $organization->id)
                    ->whereNull('partner_id')
                    ->where('public_id', $data['branch_public_id'])
                    ->firstOrFail()
                    ->id;
            }

            $code = strtoupper($data['code']);
            if (Team::query()->where('department_id', $department->id)->where('code', $code)->exists()) {
                throw ValidationException::withMessages(['code' => 'This department already has a team with that code.']);
            }

            $team = new Team();
            $team->fill($data)->forceFill([
                'department_id' => $department->id,
                'branch_id' => $branchId,
                'code' => $code,
                'status' => 'active',
            ])->save();

            return $team;
        }, 3);
    }

    public function join(Organization $organization, string $teamPublicId, array $data): TeamMember
    {
        return DB::transaction(function () use ($organization, $teamPublicId, $data) {
            $team = $this->teams($organization)->where('public_id', $teamPublicId)->lockForUpdate()->firstOrFail();
            if (!$team->isOperational()) {
                throw ValidationException::withMessages(['team' => 'The team is not operational.']);
            }

            $employee = Employee::query()->where('public_id', $data['employee_public_id'])
                ->whereHas('organizationMember', fn (Builder $query) => $query
                    ->where('organization_id', $organization->id)
                    ->where('status', 'active')
                    ->whereNotNull('joined_at')
                    ->whereNull('left_at'))
                ->where('status', 'active')
                ->whereDate('hire_date', '<=', $data['joined_at'])
                ->firstOrFail();

            $overlaps = $team->members()->where('employee_id', $employee->id)
                ->where(fn ($query) => $query
                    ->whereNull('left_at')
                    ->orWhere('left_at', '>', $data['joined_at'])
                    ->orWhere('joined_at', $data['joined_at']))
                ->exists();
            if ($overlaps) {
                throw ValidationException::withMessages(['joined_at' => 'Team membership overlaps an existing period.']);
            }

            $member = new TeamMember();
            $member->forceFill([
                'team_id' => $team->id,
                'employee_id' => $employee->id,
                'team_role' => $data['team_role'],
                'joined_at' => $data['joined_at'],
                'status' => 'active',
            ])->save();

            return $member;
        }, 3);
    }

    public function end(Organization $organization, string $teamPublicId, int $memberId, string $leftAt): TeamMember
    {
        return DB::transaction(function () use ($organization, $teamPublicId, $memberId, $leftAt) {
            $team = $this->teams($organization)->where('public_id', $teamPublicId)->lockForUpdate()->firstOrFail();
            $member = $team->members()->findOrFail($memberId);
            if ($member->left_at !== null || $member->joined_at->toDateString() > $leftAt) {
                throw ValidationException::withMessages(['left_at' => 'End date must be on or after the start of an open membership.']);
            }

            $member->forceFill(['left_at' => $leftAt, 'status' => 'inactive'])->save();

            return $member;
        }, 3);
    }
}
