<?php

namespace Tests\Support;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Customers\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait CreatesBusinessTestData
{
    protected function createTestUser(
        array $attributes = []
    ): User {
        $user = new User();

        $user->forceFill(array_merge([
            'name' => 'KHADRA Test User',
            'email' => Str::uuid() . '@example.com',
            'password' => 'TestPassword123!',
            'status' => 'active',
        ], $attributes));

        $user->save();

        return $user;
    }

    protected function createTestCountry(): int
    {
        $existing = DB::table('countries')
            ->where('iso2', 'JO')
            ->first();

        if ($existing !== null) {
            return (int) $existing->id;
        }

        return DB::table('countries')->insertGetId([
            'iso2' => 'JO',
            'iso3' => 'JOR',
            'name_ar' => 'الأردن',
            'name_en' => 'Jordan',
            'phone_code' => '+962',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function createTestOrganization(
        array $attributes = []
    ): Organization {
        $organization = new Organization();

        $organization->forceFill(array_merge([
            'legal_name' => 'KHADRA Test Organization',
            'commercial_name' => 'Test Company',
            'registration_number' => (string) Str::uuid(),
            'country_id' => $this->createTestCountry(),
            'organization_kind' => 'company',
            'status' => 'active',
            'verification_status' => 'verified',
        ], $attributes));

        $organization->save();

        return $organization;
    }

    protected function createTestMembership(
        Organization $organization,
        User $user,
        array $attributes = []
    ): OrganizationMember {
        $membership = new OrganizationMember();

        $membership->forceFill(array_merge([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'status' => 'active',
            'joined_at' => now(),
            'left_at' => null,
        ], $attributes));

        $membership->save();

        return $membership;
    }

    protected function createTestInvitation(
        Organization $organization,
        User $inviter,
        array $attributes = []
    ): OrganizationInvitation {
        $invitation = new OrganizationInvitation();

        $invitation->forceFill(array_merge([
            'organization_id' => $organization->id,
            'invited_by_user_id' => $inviter->id,
            'email' => Str::uuid() . '@example.com',
            'token_hash' => hash(
                'sha256',
                Str::random(64)
            ),
            'status' => 'pending',
            'expires_at' => now()->addDays(2),
        ], $attributes));

        $invitation->save();

        return $invitation;
    }

    protected function createTestCustomer(
        array $attributes
    ): Customer {
        $customer = new Customer();

        $customer->forceFill(array_merge([
            'customer_number' => 'CUS-' . Str::ulid(),
            'status' => 'active',
        ], $attributes));

        $customer->save();

        return $customer;
    }
}