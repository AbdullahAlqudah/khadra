<?php

namespace App\Modules\Workforce\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminEmployeeService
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

    private function employeeQuery(int $organizationId)
    {
        return DB::table('employees as e')
            ->join(
                'organization_members as m',
                'm.id',
                '=',
                'e.organization_member_id'
            )
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.organization_id', $organizationId)
            ->whereNull('m.left_at')
            ->select([
                'e.id',
                'e.public_id',
                'e.employee_number',
                'e.employment_type',
                'e.hire_date',
                'e.probation_end_date',
                'e.termination_date',
                'e.termination_reason',
                'e.status',
                'e.created_at',
                'u.name',
                'u.email',
                'm.membership_role',
            ]);
    }

    public function index(
        string $organizationPublicId,
        array $filters
    ): array {
        $organization = $this->organization(
            $organizationPublicId
        );

        $query = $this->employeeQuery($organization->id);

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($q) use ($search) {
                $q->where('u.name', 'like', "%{$search}%")
                    ->orWhere('u.email', 'like', "%{$search}%")
                    ->orWhere(
                        'e.employee_number',
                        'like',
                        "%{$search}%"
                    );
            });
        }

        if (!empty($filters['status'])) {
            $query->where('e.status', $filters['status']);
        }

        if (!empty($filters['employment_type'])) {
            $query->where(
                'e.employment_type',
                $filters['employment_type']
            );
        }

        $employees = $query
            ->orderByDesc('e.created_at')
            ->paginate(20);

        return [
            'items' => $employees->items(),
            'meta' => [
                'current_page' => $employees->currentPage(),
                'last_page' => $employees->lastPage(),
                'per_page' => $employees->perPage(),
                'total' => $employees->total(),
            ],
        ];
    }

    public function show(
        string $organizationPublicId,
        string $publicId
    ): array {
        $organization = $this->organization(
            $organizationPublicId
        );

        $employee = $this->employeeQuery($organization->id)
            ->where('e.public_id', $publicId)
            ->first();

        abort_unless($employee, 404);

        $assignments = DB::table('employee_assignments as a')
            ->join('positions as p', 'p.id', '=', 'a.position_id')
            ->join('departments as d', 'd.id', '=', 'p.department_id')
            ->where('a.employee_id', $employee->id)
            ->select([
                'a.id',
                'a.starts_at',
                'a.ends_at',
                'a.is_primary',
                'a.status',
                'p.title_ar',
                'p.title_en',
                'd.name_ar as department_ar',
                'd.name_en as department_en',
            ])
            ->orderByDesc('a.starts_at')
            ->get();

        $history = DB::table('employee_status_history')
            ->leftJoin(
                'users',
                'users.id',
                '=',
                'employee_status_history.changed_by_user_id'
            )
            ->where(
                'employee_status_history.employee_id',
                $employee->id
            )
            ->select([
                'employee_status_history.previous_status',
                'employee_status_history.new_status',
                'employee_status_history.reason',
                'employee_status_history.created_at',
                'users.name as changed_by',
            ])
            ->orderByDesc('employee_status_history.created_at')
            ->get();

        return [
            'employee' => $employee,
            'assignments' => $assignments,
            'history' => $history,
        ];
    }

    public function store(
        Request $request,
        string $organizationPublicId,
        array $data
    ): array {
        return DB::transaction(function () use (
            $request,
            $organizationPublicId,
            $data
        ) {
            $organization = $this->organization(
                $organizationPublicId
            );

            $member = DB::table('organization_members')
                ->where('id', $data['organization_member_id'])
                ->where('organization_id', $organization->id)
                ->where('status', 'active')
                ->whereNotNull('joined_at')
                ->whereNull('left_at')
                ->lockForUpdate()
                ->first();

            if (!$member) {
                throw ValidationException::withMessages([
                    'organization_member_id' =>
                        'An active member of this organization is required.',
                ]);
            }

            if (
                DB::table('employees')
                    ->where(
                        'organization_member_id',
                        $member->id
                    )
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'organization_member_id' =>
                        'This member already has an employee profile.',
                ]);
            }

            $id = DB::table('employees')->insertGetId([
                'public_id' => (string) Str::ulid(),
                'organization_member_id' => $member->id,
                'employee_number' => strtoupper(
                    trim($data['employee_number'])
                ),
                'employment_type' => $data['employment_type'],
                'hire_date' => $data['hire_date'],
                'probation_end_date' =>
                    $data['probation_end_date'] ?? null,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('employee_status_history')->insert([
                'employee_id' => $id,
                'changed_by_user_id' => $request->user()->id,
                'previous_status' => null,
                'new_status' => 'active',
                'reason' => 'Employee profile created.',
                'created_at' => now(),
            ]);

            return $this->show(
                $organizationPublicId,
                DB::table('employees')->where('id', $id)->value('public_id')
            );
        }, 3);
    }

    public function update(
        string $organizationPublicId,
        string $publicId,
        array $data
    ): array {
        return DB::transaction(function () use (
            $organizationPublicId,
            $publicId,
            $data
        ) {
            $organization = $this->organization(
                $organizationPublicId
            );

            $employee = $this->employeeQuery($organization->id)
                ->where('e.public_id', $publicId)
                ->lockForUpdate()
                ->first();

            abort_unless($employee, 404);

            DB::table('employees')
                ->where('id', $employee->id)
                ->update([
                    'employee_number' => strtoupper(
                        trim($data['employee_number'])
                    ),
                    'employment_type' => $data['employment_type'],
                    'hire_date' => $data['hire_date'],
                    'probation_end_date' =>
                        $data['probation_end_date'] ?? null,
                    'updated_at' => now(),
                ]);

            return $this->show(
                $organizationPublicId,
                $publicId
            );
        }, 3);
    }

    public function changeStatus(
        Request $request,
        string $organizationPublicId,
        string $publicId,
        array $data
    ): array {
        return DB::transaction(function () use (
            $request,
            $organizationPublicId,
            $publicId,
            $data
        ) {
            $organization = $this->organization(
                $organizationPublicId
            );

            $employee = $this->employeeQuery($organization->id)
                ->where('e.public_id', $publicId)
                ->lockForUpdate()
                ->first();

            abort_unless($employee, 404);

            $newStatus = $data['status'];

            if ($employee->status === 'terminated') {
                throw ValidationException::withMessages([
                    'status' => 'Terminated employees cannot be reactivated.',
                ]);
            }

            if ($employee->status !== $newStatus) {
                $values = [
                    'status' => $newStatus,
                    'updated_at' => now(),
                ];

                if ($newStatus === 'terminated') {
                    $values['termination_date'] =
                        $data['termination_date'];

                    $values['termination_reason'] =
                        $data['reason'];
                } elseif ($newStatus === 'active') {
                    $values['termination_date'] = null;
                    $values['termination_reason'] = null;
                }

                DB::table('employees')
                    ->where('id', $employee->id)
                    ->update($values);

                DB::table('employee_status_history')->insert([
                    'employee_id' => $employee->id,
                    'changed_by_user_id' => $request->user()->id,
                    'previous_status' => $employee->status,
                    'new_status' => $newStatus,
                    'reason' => $data['reason'] ?? null,
                    'created_at' => now(),
                ]);
            }

            return $this->show(
                $organizationPublicId,
                $publicId
            );
        }, 3);
    }
}
