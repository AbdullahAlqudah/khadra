<?php

namespace Tests\Feature\Customers;

use App\Modules\Customers\Models\Customer;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\Support\CreatesBusinessTestData;
use Tests\TestCase;

class CustomerModelTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesBusinessTestData;

    public function test_individual_customer_can_be_created(): void
    {
        $user = $this->createTestUser();

        $customer = $this->createTestCustomer([
            'customer_type' => 'individual',
            'user_id' => $user->id,
            'organization_id' => null,
        ]);

        $this->assertNotNull($customer->id);

        $this->assertTrue(
            Str::isUlid($customer->public_id)
        );

        $this->assertTrue(
            $customer->user->is($user)
        );

        $this->assertNull(
            $customer->organization
        );

        $this->assertTrue(
            $user->fresh()->customer->is($customer)
        );
    }

    public function test_organization_customer_can_be_created(): void
    {
        $organization = $this->createTestOrganization();

        $customer = $this->createTestCustomer([
            'customer_type' => 'organization',
            'user_id' => null,
            'organization_id' => $organization->id,
        ]);

        $this->assertNotNull($customer->id);

        $this->assertNull($customer->user);

        $this->assertTrue(
            $customer->organization->is($organization)
        );

        $this->assertTrue(
            $organization->fresh()->customer->is($customer)
        );
    }

    public function test_customer_uses_public_route_key(): void
    {
        $customer = $this->createTestCustomer([
            'customer_type' => 'individual',
            'user_id' => $this->createTestUser()->id,
        ]);

        $this->assertSame(
            'public_id',
            $customer->getRouteKeyName()
        );

        $this->assertSame(
            $customer->public_id,
            $customer->getRouteKey()
        );
    }

    public function test_customer_status_is_recognized(): void
    {
        $customer = $this->createTestCustomer([
            'customer_type' => 'individual',
            'user_id' => $this->createTestUser()->id,
            'status' => 'active',
        ]);

        $this->assertTrue($customer->isActive());

        $customer->forceFill([
            'status' => 'suspended',
        ]);

        $this->assertFalse($customer->isActive());
    }

    public function test_customer_cannot_have_two_owners(): void
    {
        $this->assertOwnershipRejected([
            'customer_type' => 'individual',
            'user_id' => $this->createTestUser()->id,
            'organization_id' =>
                $this->createTestOrganization()->id,
        ]);
    }

    public function test_customer_cannot_exist_without_owner(): void
    {
        $this->assertOwnershipRejected([
            'customer_type' => 'individual',
            'user_id' => null,
            'organization_id' => null,
        ]);
    }

    public function test_individual_requires_user_owner(): void
    {
        $this->assertOwnershipRejected([
            'customer_type' => 'individual',
            'user_id' => null,
            'organization_id' =>
                $this->createTestOrganization()->id,
        ]);
    }

    public function test_organization_requires_organization_owner(): void
    {
        $this->assertOwnershipRejected([
            'customer_type' => 'organization',
            'user_id' => $this->createTestUser()->id,
            'organization_id' => null,
        ]);
    }

    public function test_unknown_customer_type_is_rejected(): void
    {
        $this->assertOwnershipRejected([
            'customer_type' => 'unknown',
            'user_id' => $this->createTestUser()->id,
            'organization_id' => null,
        ]);
    }

    public function test_user_cannot_have_duplicate_customer_profiles(): void
    {
        $user = $this->createTestUser();

        $attributes = [
            'customer_type' => 'individual',
            'user_id' => $user->id,
        ];

        $this->createTestCustomer($attributes);

        $this->assertDuplicateRejected($attributes);
    }

    public function test_organization_cannot_have_duplicate_customer_profiles(): void
    {
        $organization = $this->createTestOrganization();

        $attributes = [
            'customer_type' => 'organization',
            'organization_id' => $organization->id,
        ];

        $this->createTestCustomer($attributes);

        $this->assertDuplicateRejected($attributes);
    }

    public function test_customer_number_must_be_unique(): void
    {
        $first = $this->createTestCustomer([
            'customer_type' => 'individual',
            'user_id' => $this->createTestUser()->id,
        ]);

        $this->assertDuplicateRejected([
            'customer_type' => 'individual',
            'user_id' => $this->createTestUser()->id,
            'customer_number' => $first->customer_number,
        ]);
    }

    public function test_sensitive_customer_attributes_are_protected(): void
    {
        $customer = new Customer();

        foreach ([
            'id',
            'public_id',
            'customer_number',
            'customer_type',
            'user_id',
            'organization_id',
            'status',
        ] as $attribute) {
            $this->assertFalse(
                $customer->isFillable($attribute)
            );
        }
    }

    private function assertOwnershipRejected(
        array $attributes
    ): void {
        try {
            $this->createTestCustomer($attributes);

            $this->fail(
                'Invalid customer ownership was accepted.'
            );
        } catch (QueryException $exception) {
            $this->assertContains(
                (int) $exception->errorInfo[1],
                [4025, 3819]
            );

            $this->assertStringContainsString(
                'chk_customer_ownership',
                $exception->getMessage()
            );
        }
    }

    private function assertDuplicateRejected(
        array $attributes
    ): void {
        try {
            $this->createTestCustomer($attributes);

            $this->fail(
                'Duplicate customer data was accepted.'
            );
        } catch (QueryException $exception) {
            $this->assertSame(
                1062,
                (int) $exception->errorInfo[1]
            );
        }
    }
}