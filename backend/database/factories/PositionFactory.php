<?php

namespace Database\Factories;

use App\Modules\Workforce\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PositionFactory extends Factory
{
    protected $model = Position::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'department_id' => DepartmentFactory::new(),
            'code' => 'POS-' . Str::ulid(),
            'title_ar' => 'موظف تجريبي',
            'title_en' => fake()->jobTitle(),
            'is_managerial' => false,
            'is_active' => true,
        ];
    }

    public function managerial(): static
    {
        return $this->state(fn () => [
            'is_managerial' => true,
        ]);
    }
}