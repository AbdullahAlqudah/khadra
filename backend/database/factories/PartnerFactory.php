<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Partners\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PartnerFactory extends Factory
{
    protected $model = Partner::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'partner_number' => 'PAR-' . Str::ulid(),
            'partner_type' => 'individual',
            'user_id' => User::factory(),
            'organization_id' => null,
            'status' => 'pending',
            'verification_status' => 'unverified',
            'verified_at' => null,
        ];
    }

    public function organization(): static
    {
        return $this->state(fn () => [
            'partner_type' => 'organization',
            'user_id' => null,
            'organization_id' => OrganizationFactory::new(),
        ]);
    }

    public function verified(): static
    {
        return $this->state(fn () => [
            'status' => 'active',
            'verification_status' => 'verified',
            'verified_at' => now(),
        ]);
    }
}