<?php

namespace Database\Factories;

use App\Modules\Workforce\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'organization_member_id' => OrganizationMemberFactory::new(),
            'employee_number' => 'EMP-' . Str::ulid(),
            'employment_type' => 'full_time',
            'hire_date' => now()->subMonth()->toDateString(),
            'status' => 'active',
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn () => [
            'status' => 'suspended',
        ]);
    }

    public function terminated(): static
    {
        return $this->state(fn () => [
            'status' => 'terminated',
            'termination_date' => now()->toDateString(),
        ]);
    }
}