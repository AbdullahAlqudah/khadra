<?php

namespace Database\Factories;

use App\Modules\Workforce\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'organization_id' => OrganizationFactory::new(),
            'parent_id' => null,
            'code' => 'DEP-' . Str::ulid(),
            'name_ar' => 'قسم تجريبي',
            'name_en' => fake()->words(2, true),
            'is_active' => true,
        ];
    }
}