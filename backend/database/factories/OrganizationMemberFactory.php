<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Organizations\Models\OrganizationMember;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrganizationMemberFactory extends Factory
{
    protected $model = OrganizationMember::class;

    public function definition(): array
    {
        return [
            'organization_id' => OrganizationFactory::new(),
            'user_id' => User::factory(),
            'status' => 'active',
            'joined_at' => now(),
            'left_at' => null,
        ];
    }

    public function invited(): static
    {
        return $this->state(fn () => [
            'status' => 'invited',
            'joined_at' => null,
        ]);
    }

    public function left(): static
    {
        return $this->state(fn () => [
            'status' => 'left',
            'joined_at' => now()->subMonth(),
            'left_at' => now(),
        ]);
    }
}