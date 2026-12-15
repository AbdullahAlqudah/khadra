<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Customers\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'customer_number' => 'CUS-' . Str::ulid(),
            'customer_type' => 'individual',
            'user_id' => User::factory(),
            'organization_id' => null,
            'status' => 'active',
        ];
    }

    public function organization(): static
    {
        return $this->state(fn () => [
            'customer_type' => 'organization',
            'user_id' => null,
            'organization_id' => OrganizationFactory::new(),
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => [
            'status' => 'suspended',
        ]);
    }
}