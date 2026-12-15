<?php

namespace App\Modules\Workforce\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminEmployeeCompensationService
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
        string $employeePublicId
    ): object {
        $employee = DB::table('employees as e')
            ->join(
                'organization_members as m',
                'm.id',
                '=',
                'e.organization_member_id'
            )
            ->where('e.public_id', $employeePublicId)
            ->where('m.organization_id', $organizationId)
            ->where('m.status', 'active')
            ->whereNotNull('m.joined_at')
            ->whereNull('m.left_at')
            ->first(['e.id', 'e.public_id', 'e.employee_number']);

        abort_unless($employee, 404);

        return $employee;
    }

    private function currency(int $currencyId): object
    {
        $currency = DB::table('currencies')
            ->where('id', $currencyId)
            ->where('is_active', true)
            ->first();

        if (!$currency) {
            throw ValidationException::withMessages([
                'currency_id' => 'The selected currency is invalid or inactive.',
            ]);
        }

        return $currency;
    }

    private function compensationQuery(int $organizationId)
    {
        return DB::table('employee_compensations as c')
            ->join('employees as e', 'e.id', '=', 'c.employee_id')
            ->join(
                'organization_members as m',
                'm.id',
                '=',
                'e.organization_member_id'
            )
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->join('currencies as cur', 'cur.id', '=', 'c.currency_id')
            ->leftJoin(
                'users as approver',
                'approver.id',
                '=',
                'c.approved_by_user_id'
            )
            ->where('m.organization_id', $organizationId)
            ->select([
                'c.id',
                'c.employee_id',
                'c.currency_id',
                'c.compensation_type',
                'c.base_amount',
                'c.payment_frequency',
                'c.effective_from',
                'c.effective_until',
                'c.approved_by_user_id',
                'c.notes',
                'c.created_at',
                'e.public_id as employee_public_id',
                'e.employee_number',
                'u.name as employee_name',
                'cur.code as currency_code',
                'cur.name_ar as currency_name_ar',
                'cur.name_en as currency_name_en',
                'cur.symbol as currency_symbol',
                'cur.decimal_places as currency_decimal_places',
                'approver.name as approved_by_name',
            ]);
    }

    private function validatePeriod(
        int $employeeId,
        string $type,
        string $startsAt,
        ?string $endsAt,
        ?int $ignoreId = null
    ): void {
        if (!(new WorkforceIntegrityRules())->validPeriod(
            $startsAt,
            $endsAt
        )) {
            throw ValidationException::withMessages([
                'effective_from' => 'Invalid compensation effective period.',
            ]);
        }

        $query = DB::table('employee_compensations')
            ->where('employee_id', $employeeId)
            ->where('compensation_type', $type)
            ->where('effective_from', '<=', $endsAt ?? '9999-12-31')
            ->where(function ($q) use ($startsAt) {
                $q->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $startsAt);
            });

        if ($ignoreId !== null) {
            $query->where('id', '<>', $ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'effective_from' =>
                'Another compensation of this type overlaps the selected period.',
            ]);
        }
    }

    public function index(
        string $organizationPublicId,
        string $employeePublicId,
        array $filters = []
    ): array {
        $organization = $this->organization($organizationPublicId);

        $employee = $this->employee(
            $organization->id,
            $employeePublicId
        );

        $query = $this->compensationQuery($organization->id)
            ->where('c.employee_id', $employee->id);

        if (!empty($filters['compensation_type'])) {
            $query->where(
                'c.compensation_type',
                $filters['compensation_type']
            );
        }

        if (!empty($filters['payment_frequency'])) {
            $query->where(
                'c.payment_frequency',
                $filters['payment_frequency']
            );
        }

        if (isset($filters['approval_status'])) {
            if ($filters['approval_status'] === 'approved') {
                $query->whereNotNull('c.approved_by_user_id');
            } elseif ($filters['approval_status'] === 'pending') {
                $query->whereNull('c.approved_by_user_id');
            }
        }

        $result = $query
            ->orderByDesc('c.effective_from')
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
        int $compensationId
    ): object {
        $organization = $this->organization($organizationPublicId);

        $employee = $this->employee(
            $organization->id,
            $employeePublicId
        );

        $compensation = $this->compensationQuery($organization->id)
            ->where('c.employee_id', $employee->id)
            ->where('c.id', $compensationId)
            ->first();

        abort_unless($compensation, 404);

        return $compensation;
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

            $employee = $this->employee(
                $organization->id,
                $employeePublicId
            );

            $this->currency((int) $data['currency_id']);

            $this->validatePeriod(
                $employee->id,
                $data['compensation_type'],
                $data['effective_from'],
                $data['effective_until'] ?? null
            );

            $id = DB::table('employee_compensations')
                ->insertGetId([
                    'employee_id' => $employee->id,
                    'currency_id' => $data['currency_id'],
                    'compensation_type' => $data['compensation_type'],
                    'base_amount' => $data['base_amount'],
                    'payment_frequency' => $data['payment_frequency'],
                    'effective_from' => $data['effective_from'],
                    'effective_until' => $data['effective_until'] ?? null,
                    'approved_by_user_id' => null,
                    'notes' => $data['notes'] ?? null,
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
        int $compensationId,
        array $data
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $employeePublicId,
            $compensationId,
            $data
        ) {
            $organization = $this->organization($organizationPublicId);

            $employee = $this->employee(
                $organization->id,
                $employeePublicId
            );

            $compensation = DB::table('employee_compensations')
                ->where('id', $compensationId)
                ->where('employee_id', $employee->id)
                ->lockForUpdate()
                ->first();

            abort_unless($compensation, 404);

            if ($compensation->approved_by_user_id !== null) {
                throw ValidationException::withMessages([
                    'compensation' =>
                    'Approved compensation cannot be edited. Create a new compensation record instead.',
                ]);
            }

            $this->currency((int) $data['currency_id']);

            $this->validatePeriod(
                $employee->id,
                $data['compensation_type'],
                $data['effective_from'],
                $data['effective_until'] ?? null,
                $compensationId
            );

            DB::table('employee_compensations')
                ->where('id', $compensationId)
                ->update([
                    'currency_id' => $data['currency_id'],
                    'compensation_type' => $data['compensation_type'],
                    'base_amount' => $data['base_amount'],
                    'payment_frequency' => $data['payment_frequency'],
                    'effective_from' => $data['effective_from'],
                    'effective_until' => $data['effective_until'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'updated_at' => now(),
                ]);

            return $this->show(
                $organizationPublicId,
                $employeePublicId,
                $compensationId
            );
        }, 3);
    }

    public function approve(
        string $organizationPublicId,
        string $employeePublicId,
        int $compensationId,
        int $approverId
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $employeePublicId,
            $compensationId,
            $approverId
        ) {
            $organization = $this->organization($organizationPublicId);

            $employee = $this->employee(
                $organization->id,
                $employeePublicId
            );

            $compensation = DB::table('employee_compensations')
                ->where('id', $compensationId)
                ->where('employee_id', $employee->id)
                ->lockForUpdate()
                ->first();

            abort_unless($compensation, 404);

            if ($compensation->approved_by_user_id !== null) {
                throw ValidationException::withMessages([
                    'compensation' => 'This compensation is already approved.',
                ]);
            }

            $this->currency((int) $compensation->currency_id);

            if ((float) $compensation->base_amount < 0) {
                throw ValidationException::withMessages([
                    'base_amount' => 'Compensation amount cannot be negative.',
                ]);
            }

            $this->validatePeriod(
                $employee->id,
                $compensation->compensation_type,
                $compensation->effective_from,
                $compensation->effective_until,
                $compensationId
            );

            DB::table('employee_compensations')
                ->where('id', $compensationId)
                ->update([
                    'approved_by_user_id' => $approverId,
                    'updated_at' => now(),
                ]);

            return $this->show(
                $organizationPublicId,
                $employeePublicId,
                $compensationId
            );
        }, 3);
    }
}
