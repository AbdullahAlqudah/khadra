<?php

namespace Tests\Feature\Partners;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CreatesPartnerTestData;
use Tests\TestCase;

class PartnerActivityTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesPartnerTestData;

    public function test_partner_activity_relationships_work(): void
    {
        $partner = $this->createIndividualTestPartner();

        $activity = $this->createTestActivity('supplier');

        $record = $this->createTestPartnerActivity(
            $partner,
            $activity
        );

        $this->assertTrue(
            $record->partner->is($partner)
        );

        $this->assertTrue(
            $record->activity->is($activity)
        );

        $this->assertTrue(
            $partner->partnerActivities()
                ->get()
                ->contains($record)
        );

        $this->assertTrue(
            $activity->partnerActivities()
                ->get()
                ->contains($record)
        );
    }

    public function test_partner_can_have_multiple_activities(): void
    {
        $partner = $this->createIndividualTestPartner();

        $supplier = $this->createTestActivity('supplier');

        $nursery = $this->createTestActivity('nursery');

        $this->createTestPartnerActivity(
            $partner,
            $supplier
        );

        $this->createTestPartnerActivity(
            $partner,
            $nursery
        );

        $this->assertSame(
            2,
            $partner->activities()->count()
        );

        $this->assertTrue(
            $partner->activities()->get()->contains($supplier)
        );

        $this->assertTrue(
            $partner->activities()->get()->contains($nursery)
        );
    }

    public function test_activity_can_have_multiple_partners(): void
    {
        $activity = $this->createTestActivity('supplier');

        $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $activity
        );

        $this->createTestPartnerActivity(
            $this->createOrganizationTestPartner(),
            $activity
        );

        $this->assertSame(
            2,
            $activity->partners()->count()
        );
    }

    public function test_duplicate_partner_activity_is_rejected(): void
    {
        $partner = $this->createIndividualTestPartner();

        $activity = $this->createTestActivity('supplier');

        $this->createTestPartnerActivity(
            $partner,
            $activity
        );

        try {
            $this->createTestPartnerActivity(
                $partner,
                $activity
            );

            $this->fail(
                'Duplicate activity was accepted.'
            );
        } catch (QueryException $exception) {
            $this->assertSame(
                1062,
                (int) $exception->errorInfo[1]
            );
        }
    }

    public function test_duplicate_activity_code_is_rejected(): void
    {
        $code = 'test_' . strtolower(
            (string) \Illuminate\Support\Str::ulid()
        );

        $this->createStrictTestActivity($code);

        try {
            $this->createStrictTestActivity($code);

            $this->fail(
                'Duplicate activity code was accepted.'
            );
        } catch (QueryException $exception) {
            $this->assertSame(
                1062,
                (int) $exception->errorInfo[1]
            );
        }
    }


    public function test_active_activity_relationship_filters_records(): void
    {
        $partner = $this->createIndividualTestPartner();

        $active = $this->createTestPartnerActivity(
            $partner,
            $this->createTestActivity('supplier')
        );

        $this->createTestPartnerActivity(
            $partner,
            $this->createTestActivity('nursery'),
            [
                'status' => 'inactive',
            ]
        );

        $records = $partner->activeActivities()->get();

        $this->assertCount(1, $records);

        $this->assertTrue(
            $records->first()->is($active)
        );
    }

    public function test_activity_approval_relationship_works(): void
    {
        $approver = $this->createTestUser();

        $record = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('supplier'),
            [
                'approved_by_user_id' => $approver->id,
            ]
        );

        $this->assertTrue(
            $record->approvedBy->is($approver)
        );

        $this->assertTrue(
            $approver->approvedPartnerActivities()
                ->get()
                ->contains($record)
        );
    }

    public function test_activity_status_helpers_work(): void
    {
        $record = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('supplier')
        );

        $this->assertTrue($record->isActive());

        $this->assertTrue($record->isVerified());

        $this->assertTrue($record->isApproved());

        $this->assertFalse($record->isSuspended());
    }

    public function test_supplier_activity_is_recognized(): void
    {
        $record = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('supplier')
        );

        $this->assertTrue($record->isSupplier());

        $this->assertFalse($record->isNursery());
    }

    public function test_supplier_without_profile_cannot_operate(): void
    {
        $record = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('supplier')
        );

        $this->assertFalse(
            $record->hasRequiredProfile()
        );

        $this->assertFalse(
            $record->canOperate()
        );
    }

    public function test_expired_license_prevents_operation(): void
    {
        $record = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('marketplace_seller'),
            [
                'license_expires_at' => now()->subDay(),
            ]
        );

        $this->assertFalse($record->canOperate());
    }

    public function test_pending_approval_prevents_operation(): void
    {
        $record = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('marketplace_seller'),
            [
                'approval_status' => 'pending',
                'approved_by_user_id' => null,
                'approved_at' => null,
            ]
        );

        $this->assertFalse($record->isApproved());

        $this->assertFalse($record->canOperate());
    }

    public function test_suspended_activity_cannot_operate(): void
    {
        $record = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('marketplace_seller'),
            [
                'status' => 'suspended',
                'suspended_at' => now(),
            ]
        );

        $this->assertTrue($record->isSuspended());

        $this->assertFalse($record->canOperate());
    }

    public function test_approved_marketplace_activity_can_operate(): void
    {
        $record = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('marketplace_seller')
        );

        $this->assertTrue($record->canOperate());
    }

    public function test_inactive_activity_definition_prevents_operation(): void
    {
        $activity = $this->createTestActivity(
            'marketplace_seller',
            [
                'is_active' => false,
            ]
        );

        $record = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $activity
        );

        $this->assertFalse($record->canOperate());
    }
}