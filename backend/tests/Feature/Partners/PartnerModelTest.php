<?php

namespace Tests\Feature\Partners;

use App\Modules\Partners\Models\Partner;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\Support\CreatesPartnerTestData;
use Tests\TestCase;

class PartnerModelTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesPartnerTestData;

    public function test_individual_partner_can_be_created(): void
    {
        $partner = $this->createIndividualTestPartner();

        $this->assertNotNull($partner->id);

        $this->assertNotNull($partner->user);

        $this->assertNull($partner->organization);

        $this->assertTrue(
            $partner->user->partner->is($partner)
        );
    }

    public function test_organization_partner_can_be_created(): void
    {
        $partner = $this->createOrganizationTestPartner();

        $this->assertNotNull($partner->organization);

        $this->assertNull($partner->user);

        $this->assertTrue(
            $partner->organization->partner->is($partner)
        );
    }

    public function test_partner_has_valid_public_id(): void
    {
        $partner = $this->createIndividualTestPartner();

        $this->assertTrue(
            Str::isUlid($partner->public_id)
        );

        $this->assertSame(
            'public_id',
            $partner->getRouteKeyName()
        );
    }

    public function test_active_verified_partner_is_recognized(): void
    {
        $partner = $this->createIndividualTestPartner();

        $this->assertTrue($partner->isActive());

        $this->assertTrue($partner->isVerified());
    }

    public function test_user_can_be_customer_and_partner(): void
    {
        $user = $this->createTestUser();

        $customer = $this->createTestCustomer([
            'customer_type' => 'individual',
            'user_id' => $user->id,
        ]);

        $partner = $this->createTestPartner([
            'user_id' => $user->id,
        ]);

        $this->assertTrue(
            $user->fresh()->customer->is($customer)
        );

        $this->assertTrue(
            $user->fresh()->partner->is($partner)
        );
    }

    public function test_organization_can_be_customer_and_partner(): void
    {
        $organization = $this->createTestOrganization();

        $customer = $this->createTestCustomer([
            'customer_type' => 'organization',
            'organization_id' => $organization->id,
        ]);

        $partner = $this->createTestPartner([
            'partner_type' => 'organization',
            'organization_id' => $organization->id,
        ]);

        $this->assertTrue(
            $organization->fresh()->customer->is($customer)
        );

        $this->assertTrue(
            $organization->fresh()->partner->is($partner)
        );
    }

    public function test_partner_cannot_have_two_owners(): void
    {
        $this->assertOwnershipRejected([
            'user_id' => $this->createTestUser()->id,
            'organization_id' =>
                $this->createTestOrganization()->id,
        ]);
    }

    public function test_partner_cannot_exist_without_owner(): void
    {
        $this->assertOwnershipRejected([
            'user_id' => null,
            'organization_id' => null,
        ]);
    }

    public function test_individual_partner_requires_user(): void
    {
        $this->assertOwnershipRejected([
            'partner_type' => 'individual',
            'organization_id' =>
                $this->createTestOrganization()->id,
        ]);
    }

    public function test_organization_partner_requires_organization(): void
    {
        $this->assertOwnershipRejected([
            'partner_type' => 'organization',
            'user_id' => $this->createTestUser()->id,
        ]);
    }

    public function test_unknown_partner_type_is_rejected(): void
    {
        $this->assertOwnershipRejected([
            'partner_type' => 'unknown',
            'user_id' => $this->createTestUser()->id,
        ]);
    }

    public function test_duplicate_user_partner_is_rejected(): void
    {
        $partner = $this->createIndividualTestPartner();

        $this->assertDuplicateRejected([
            'user_id' => $partner->user_id,
        ]);
    }

    public function test_duplicate_organization_partner_is_rejected(): void
    {
        $partner = $this->createOrganizationTestPartner();

        $this->assertDuplicateRejected([
            'partner_type' => 'organization',
            'organization_id' => $partner->organization_id,
        ]);
    }

    public function test_duplicate_partner_number_is_rejected(): void
    {
        $partner = $this->createIndividualTestPartner();

        $this->assertDuplicateRejected([
            'partner_number' => $partner->partner_number,
            'user_id' => $this->createTestUser()->id,
        ]);
    }

    public function test_sensitive_partner_attributes_are_protected(): void
    {
        $partner = new Partner();

        foreach ([
            'id',
            'public_id',
            'partner_number',
            'partner_type',
            'user_id',
            'organization_id',
            'status',
            'verification_status',
            'verified_at',
        ] as $attribute) {
            $this->assertFalse(
                $partner->isFillable($attribute)
            );
        }
    }

    private function assertOwnershipRejected(
        array $attributes
    ): void {
        try {
            $this->createTestPartner($attributes);

            $this->fail(
                'Invalid partner ownership was accepted.'
            );
        } catch (QueryException $exception) {
            $this->assertContains(
                (int) $exception->errorInfo[1],
                [4025, 3819]
            );

            $this->assertStringContainsString(
                'chk_partner_ownership',
                $exception->getMessage()
            );
        }
    }

    private function assertDuplicateRejected(
        array $attributes
    ): void {
        try {
            $this->createTestPartner($attributes);

            $this->fail(
                'Duplicate partner data was accepted.'
            );
        } catch (QueryException $exception) {
            $this->assertSame(
                1062,
                (int) $exception->errorInfo[1]
            );
        }
    }
}