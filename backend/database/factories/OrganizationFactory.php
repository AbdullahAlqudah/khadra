<?php

namespace Database\Factories;

use App\Modules\Organizations\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'legal_name' => fake()->company(),
            'commercial_name' => fake()->company(),
            'registration_number' => (string) Str::uuid(),
            'country_id' => fn () => DB::table('countries')
                ->where('iso2', 'JO')->firstOrFail()->id,
            'organization_kind' => 'company',
            'business_email' => fake()->companyEmail(),
            'status' => 'active',
            'verification_status' => 'verified',
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => 'pending',
            'verification_status' => 'unverified',
        ]);
    }
}