<?php

namespace Tests\Feature\Organizations;

use App\Modules\Organizations\Models\Organization;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\Support\CreatesBusinessTestData;
use Tests\TestCase;

class OrganizationModelTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesBusinessTestData;

    public function test_organization_can_be_created(): void
    {
        $organization = $this->createTestOrganization();

        $this->assertNotNull($organization->id);

        $this->assertDatabaseHas('organizations', [
            'id' => $organization->id,
            'legal_name' => $organization->legal_name,
            'status' => 'active',
        ]);
    }

    public function test_organization_has_valid_public_id(): void
    {
        $organization = $this->createTestOrganization();

        $this->assertTrue(
            Str::isUlid($organization->public_id)
        );

        $this->assertSame(
            'public_id',
            $organization->getRouteKeyName()
        );

        $this->assertSame(
            'id',
            $organization->getKeyName()
        );
    }

    public function test_organization_belongs_to_country(): void
    {
        $organization = $this->createTestOrganization();

        $this->assertNotNull(
            $organization->country
        );

        $this->assertSame(
            'JO',
            $organization->country->iso2
        );
    }

    public function test_active_organization_is_recognized(): void
    {
        $organization = $this->createTestOrganization();

        $this->assertTrue(
            $organization->isActive()
        );

        $this->assertTrue(
            $organization->isVerified()
        );

        $this->assertFalse(
            $organization->isPending()
        );
    }

    public function test_pending_organization_is_recognized(): void
    {
        $organization = $this->createTestOrganization([
            'status' => 'pending',
            'verification_status' => 'unverified',
        ]);

        $this->assertTrue(
            $organization->isPending()
        );

        $this->assertFalse(
            $organization->isActive()
        );

        $this->assertFalse(
            $organization->isVerified()
        );
    }

    public function test_sensitive_attributes_are_protected(): void
    {
        $organization = new Organization();

        foreach (
            [
                'id',
                'public_id',
                'status',
                'verification_status',
            ] as $attribute
        ) {
            $this->assertFalse(
                $organization->isFillable($attribute)
            );
        }
    }

    public function test_organization_can_be_soft_deleted(): void
    {
        $organization = $this->createTestOrganization();

        $organization->delete();

        $this->assertSoftDeleted('organizations', [
            'id' => $organization->id,
        ]);

        $this->assertNull(
            Organization::find($organization->id)
        );

        $this->assertNotNull(
            Organization::withTrashed()
                ->find($organization->id)
        );
    }

    public function test_organization_can_be_restored(): void
    {
        $organization = $this->createTestOrganization();

        $organization->delete();

        $organization->restore();

        $this->assertNotSoftDeleted('organizations', [
            'id' => $organization->id,
        ]);

        $this->assertNotNull(
            Organization::find($organization->id)
        );
    }

    public function test_duplicate_registration_is_rejected(): void
    {
        $organization = $this->createTestOrganization();

        try {
            $this->createTestOrganization([
                'country_id' => $organization->country_id,
                'registration_number' =>
                $organization->registration_number,
            ]);

            $this->fail(
                'Duplicate registration was accepted.'
            );
        } catch (QueryException $exception) {
            $this->assertSame(
                1062,
                (int) $exception->errorInfo[1]
            );
        }
    }
}
