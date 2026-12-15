<?php

namespace App\Modules\Workforce\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminEmployeeAssignmentService
{
    private function organization(string $publicId): object
    {
        $organization = DB::table('organizations')
            ->where('public_id', $publicId)
            ->whereNull('deleted_at')
            ->first();

        abort_unless($organization, 404);

        return $organization;
    }

    private function employee(
        int $organizationId,
        string $publicId
    ): object {
        $employee = DB::table('employees as e')
            ->join(
                'organization_members as m',
                'm.id',
                '=',
                'e.organization_member_id'
            )
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('e.public_id', $publicId)
            ->where('m.organization_id', $organizationId)
            ->where('m.status', 'active')
            ->whereNotNull('m.joined_at')
            ->whereNull('m.left_at')
            ->where('e.status', 'active')
            ->select('e.*', 'u.name', 'u.email')
            ->first();

        if (!$employee) {
            throw ValidationException::withMessages([
                'employee_public_id' => 'Active employee not found in this organization.',
            ]);
        }

        return $employee;
    }

    private function position(
        int $organizationId,
        string $publicId
    ): object {
        $position = DB::table('positions as p')
            ->join('departments as d', 'd.id', '=', 'p.department_id')
            ->where('p.public_id', $publicId)
            ->where('d.organization_id', $organizationId)
            ->where('p.is_active', true)
            ->where('d.is_active', true)
            ->select('p.*', 'd.name_ar as department_ar', 'd.name_en as department_en')
            ->first();

        if (!$position) {
            throw ValidationException::withMessages([
                'position_public_id' => 'Invalid active position for this organization.',
            ]);
        }

        return $position;
    }

    private function branch(
        int $organizationId,
        ?string $publicId
    ): ?object {
        if (!$publicId) {
            return null;
        }

        $branch = DB::table('branches')
            ->where('public_id', $publicId)
            ->where('organization_id', $organizationId)
            ->whereNull('partner_id')
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->first();

        if (!$branch) {
            throw ValidationException::withMessages([
                'branch_public_id' => 'Invalid active organization branch.',
            ]);
        }

        return $branch;
    }

    private function manager(
        int $organizationId,
        ?string $publicId,
        int $employeeId
    ): ?object {
        if (!$publicId) {
            return null;
        }

        $manager = $this->employee($organizationId, $publicId);

        if ((int) $manager->id === $employeeId) {
            throw ValidationException::withMessages([
                'manager_public_id' => 'An employee cannot manage themselves.',
            ]);
        }

        return $manager;
    }

    private function ensurePrimaryAvailable(
        int $employeeId,
        string $startsAt,
        ?string $endsAt,
        ?int $ignoreId = null
    ): void {
        $query = DB::table('employee_assignments')
            ->where('employee_id', $employeeId)
            ->where('status', 'active')
            ->where('is_primary', true)
            ->where('starts_at', '<=', $endsAt ?? '9999-12-31')
            ->where(function ($q) use ($startsAt) {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $startsAt);
            });

        if ($ignoreId) {
            $query->where('id', '<>', $ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'is_primary' => 'Another primary assignment overlaps this period.',
            ]);
        }
    }

    private function assignmentQuery(int $organizationId)
    {
        return DB::table('employee_assignments as a')
            ->join('employees as e', 'e.id', '=', 'a.employee_id')
            ->join('organization_members as m', 'm.id', '=', 'e.organization_member_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->join('positions as p', 'p.id', '=', 'a.position_id')
            ->join('departments as d', 'd.id', '=', 'p.department_id')
            ->leftJoin('branches as b', 'b.id', '=', 'a.branch_id')
            ->leftJoin('employees as me', 'me.id', '=', 'a.manager_employee_id')
            ->leftJoin('organization_members as mm', 'mm.id', '=', 'me.organization_member_id')
            ->leftJoin('users as mu', 'mu.id', '=', 'mm.user_id')
            ->where('m.organization_id', $organizationId)
            ->whereNull('m.left_at')
            ->where('d.organization_id', $organizationId)
            ->select([
                'a.id',
                'a.employee_id',
                'a.position_id',
                'a.branch_id',
                'a.manager_employee_id',
                'a.starts_at',
                'a.ends_at',
                'a.is_primary',
                'a.status',
                'a.created_at',
                'e.public_id as employee_public_id',
                'e.employee_number',
                'u.name as employee_name',
                'u.email as employee_email',
                'p.public_id as position_public_id',
                'p.title_ar as position_ar',
                'p.title_en as position_en',
                'd.name_ar as department_ar',
                'd.name_en as department_en',
                'b.public_id as branch_public_id',
                'b.name_ar as branch_ar',
                'b.name_en as branch_en',
                'me.public_id as manager_public_id',
                'mu.name as manager_name',
            ]);
    }

    public function index(
        string $organizationPublicId,
        string $employeePublicId,
        array $filters = []
    ): array {
        $organization = $this->organization($organizationPublicId);
        $employee = $this->employee($organization->id, $employeePublicId);

        $query = $this->assignmentQuery($organization->id)
            ->where('a.employee_id', $employee->id);

        if (!empty($filters['status'])) {
            $query->where('a.status', $filters['status']);
        }

        if (isset($filters['is_primary'])) {
            $query->where('a.is_primary', $filters['is_primary']);
        }

        $result = $query
            ->orderByDesc('a.starts_at')
            ->paginate(20);

        return [
            'items' => $result->items(),
            'meta' => [
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'per_page' => $result->perPage(),
                'total' => $result->total(),
            ],
        ];
    }

    public function show(
        string $organizationPublicId,
        string $employeePublicId,
        int $assignmentId
    ): object {
        $organization = $this->organization($organizationPublicId);
        $employee = $this->employee($organization->id, $employeePublicId);

        $assignment = $this->assignmentQuery($organization->id)
            ->where('a.employee_id', $employee->id)
            ->where('a.id', $assignmentId)
            ->first();

        abort_unless($assignment, 404);

        return $assignment;
    }

    public function store(
        string $organizationPublicId,
        string $employeePublicId,
        array $data
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $employeePublicId,
            $data
        ) {
            $organization = $this->organization($organizationPublicId);
            $employee = $this->employee($organization->id, $employeePublicId);

            $position = $this->position(
                $organization->id,
                $data['position_public_id']
            );

            $branch = $this->branch(
                $organization->id,
                $data['branch_public_id'] ?? null
            );

            $manager = $this->manager(
                $organization->id,
                $data['manager_public_id'] ?? null,
                $employee->id
            );

            $isPrimary = (bool) ($data['is_primary'] ?? false);

            if ($isPrimary) {
                $this->ensurePrimaryAvailable(
                    $employee->id,
                    $data['starts_at'],
                    $data['ends_at'] ?? null
                );
            }

            $id = DB::table('employee_assignments')->insertGetId([
                'employee_id' => $employee->id,
                'position_id' => $position->id,
                'branch_id' => $branch?->id,
                'manager_employee_id' => $manager?->id,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'] ?? null,
                'is_primary' => $isPrimary,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $this->show(
                $organizationPublicId,
                $employeePublicId,
                $id
            );
        }, 3);
    }

    public function update(
        string $organizationPublicId,
        string $employeePublicId,
        int $assignmentId,
        array $data
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $employeePublicId,
            $assignmentId,
            $data
        ) {
            $organization = $this->organization($organizationPublicId);
            $employee = $this->employee($organization->id, $employeePublicId);

            $assignment = DB::table('employee_assignments')
                ->where('id', $assignmentId)
                ->where('employee_id', $employee->id)
                ->lockForUpdate()
                ->first();

            abort_unless($assignment, 404);

            if ($assignment->status !== 'active') {
                throw ValidationException::withMessages([
                    'assignment' => 'Inactive assignments cannot be modified.',
                ]);
            }

            $position = $this->position(
                $organization->id,
                $data['position_public_id']
            );

            $branch = $this->branch(
                $organization->id,
                $data['branch_public_id'] ?? null
            );

            $manager = $this->manager(
                $organization->id,
                $data['manager_public_id'] ?? null,
                $employee->id
            );

            $isPrimary = (bool) ($data['is_primary'] ?? false);

            if ($isPrimary) {
                $this->ensurePrimaryAvailable(
                    $employee->id,
                    $data['starts_at'],
                    $data['ends_at'] ?? null,
                    $assignmentId
                );
            }

            DB::table('employee_assignments')
                ->where('id', $assignmentId)
                ->update([
                    'position_id' => $position->id,
                    'branch_id' => $branch?->id,
                    'manager_employee_id' => $manager?->id,
                    'starts_at' => $data['starts_at'],
                    'ends_at' => $data['ends_at'] ?? null,
                    'is_primary' => $isPrimary,
                    'updated_at' => now(),
                ]);

            return $this->show(
                $organizationPublicId,
                $employeePublicId,
                $assignmentId
            );
        }, 3);
    }

    public function changeStatus(
        string $organizationPublicId,
        string $employeePublicId,
        int $assignmentId,
        array $data
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $employeePublicId,
            $assignmentId,
            $data
        ) {
            $organization = $this->organization($organizationPublicId);
            $employee = $this->employee($organization->id, $employeePublicId);

            $assignment = DB::table('employee_assignments')
                ->where('id', $assignmentId)
                ->where('employee_id', $employee->id)
                ->lockForUpdate()
                ->first();

            abort_unless($assignment, 404);

            if ($assignment->status === 'inactive') {
                throw ValidationException::withMessages([
                    'status' => 'This assignment is already inactive.',
                ]);
            }

            if ($data['ends_at'] < $assignment->starts_at) {
                throw ValidationException::withMessages([
                    'ends_at' => 'End date cannot precede start date.',
                ]);
            }

            DB::table('employee_assignments')
                ->where('id', $assignmentId)
                ->update([
                    'status' => 'inactive',
                    'ends_at' => $data['ends_at'],
                    'is_primary' => false,
                    'updated_at' => now(),
                ]);

            return $this->show(
                $organizationPublicId,
                $employeePublicId,
                $assignmentId
            );
        }, 3);
    }
}
