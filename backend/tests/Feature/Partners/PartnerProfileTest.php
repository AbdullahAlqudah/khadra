<?php

namespace Tests\Feature\Partners;

use App\Modules\Partners\Models\Profiles\SupplierProfile;
use App\Modules\Partners\Models\Profiles\NurseryProfile;
use App\Modules\Partners\Models\Profiles\ServiceProviderProfile;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CreatesPartnerTestData;
use Tests\TestCase;

class PartnerProfileTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesPartnerTestData;

    public function test_supplier_profile_relationships_work(): void
    {
        $activity = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('supplier')
        );

        $profile = new SupplierProfile();

        $profile->forceFill([
            'partner_activity_id' => $activity->id,
            'supplier_type' => 'local',
            'supports_wholesale' => true,
            'supports_import' => false,
            'provides_delivery' => true,
        ])->save();

        $this->assertTrue(
            $profile->partnerActivity->is($activity)
        );

        $this->assertTrue(
            $activity->fresh()->supplierProfile->is($profile)
        );

        $this->assertTrue(
            $profile->hasValidActivity()
        );

        $this->assertTrue(
            $activity->fresh()->hasRequiredProfile()
        );
    }

    public function test_supplier_with_valid_profile_can_operate(): void
    {
        $activity = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('supplier')
        );

        $profile = new SupplierProfile();

        $profile->forceFill([
            'partner_activity_id' => $activity->id,
            'supplier_type' => 'local',
        ])->save();

        $this->assertTrue(
            $activity->fresh()->canOperate()
        );

        $this->assertTrue(
            $profile->fresh()->isOperational()
        );
    }

    public function test_supplier_profile_casts_work(): void
    {
        $profile = new SupplierProfile();

        $profile->forceFill([
            'default_lead_time_days' => '7',
            'default_payment_term_days' => '30',
            'supports_wholesale' => 1,
            'supports_import' => 0,
            'provides_delivery' => 1,
        ]);

        $this->assertSame(
            7,
            $profile->default_lead_time_days
        );

        $this->assertSame(
            30,
            $profile->default_payment_term_days
        );

        $this->assertTrue($profile->supports_wholesale);

        $this->assertFalse($profile->supports_import);

        $this->assertTrue($profile->provides_delivery);
    }

    public function test_nursery_profile_relationships_work(): void
    {
        $activity = $this->createTestPartnerActivity(
            $this->createOrganizationTestPartner(),
            $this->createTestActivity('nursery')
        );

        $profile = new NurseryProfile();

        $profile->forceFill([
            'partner_activity_id' => $activity->id,
            'produces_plants' => true,
            'sells_retail' => true,
            'sells_wholesale' => true,
            'supports_custom_production' => true,
        ])->save();

        $this->assertTrue(
            $profile->partnerActivity->is($activity)
        );

        $this->assertTrue(
            $activity->fresh()->nurseryProfile->is($profile)
        );

        $this->assertTrue($profile->hasValidActivity());

        $this->assertTrue($profile->fresh()->isOperational());
    }

    public function test_nursery_without_profile_cannot_operate(): void
    {
        $activity = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('nursery')
        );

        $this->assertFalse(
            $activity->hasRequiredProfile()
        );

        $this->assertFalse(
            $activity->canOperate()
        );
    }

    public function test_nursery_profile_casts_work(): void
    {
        $profile = new NurseryProfile();

        $profile->forceFill([
            'produces_plants' => 1,
            'sells_retail' => 1,
            'sells_wholesale' => 0,
            'allows_customer_visits' => 1,
        ]);

        $this->assertTrue($profile->produces_plants);

        $this->assertTrue($profile->sells_retail);

        $this->assertFalse($profile->sells_wholesale);

        $this->assertTrue($profile->allows_customer_visits);
    }

    public function test_service_provider_profile_relationships_work(): void
    {
        $activity = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('service_provider')
        );

        $profile = new ServiceProviderProfile();

        $profile->forceFill([
            'partner_activity_id' => $activity->id,
            'years_of_experience' => 5,
            'provides_on_site_services' => true,
            'supports_maintenance_contracts' => true,
        ])->save();

        $this->assertTrue(
            $profile->partnerActivity->is($activity)
        );

        $this->assertTrue(
            $activity->fresh()
                ->serviceProviderProfile
                ->is($profile)
        );

        $this->assertTrue($profile->hasValidActivity());

        $this->assertTrue($profile->fresh()->isOperational());
    }

    public function test_service_provider_without_profile_cannot_operate(): void
    {
        $activity = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('service_provider')
        );

        $this->assertFalse(
            $activity->hasRequiredProfile()
        );

        $this->assertFalse(
            $activity->canOperate()
        );
    }

    public function test_service_provider_casts_work(): void
    {
        $profile = new ServiceProviderProfile();

        $profile->forceFill([
            'years_of_experience' => '5',
            'provides_on_site_services' => 1,
            'provides_remote_services' => 0,
            'supports_maintenance_contracts' => 1,
        ]);

        $this->assertSame(
            5,
            $profile->years_of_experience
        );

        $this->assertTrue(
            $profile->provides_on_site_services
        );

        $this->assertFalse(
            $profile->provides_remote_services
        );

        $this->assertTrue(
            $profile->supports_maintenance_contracts
        );
    }

    public function test_supplier_profile_rejects_wrong_activity_type(): void
    {
        $activity = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('nursery')
        );

        $profile = new SupplierProfile();

        $profile->forceFill([
            'partner_activity_id' => $activity->id,
        ]);

        $this->assertFalse(
            $profile->hasValidActivity()
        );

        $this->assertFalse(
            $profile->isOperational()
        );
    }

    public function test_nursery_profile_rejects_wrong_activity_type(): void
    {
        $activity = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('supplier')
        );

        $profile = new NurseryProfile();

        $profile->forceFill([
            'partner_activity_id' => $activity->id,
        ]);

        $this->assertFalse(
            $profile->hasValidActivity()
        );

        $this->assertFalse(
            $profile->isOperational()
        );
    }

    public function test_service_profile_rejects_wrong_activity_type(): void
    {
        $activity = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity('supplier')
        );

        $profile = new ServiceProviderProfile();

        $profile->forceFill([
            'partner_activity_id' => $activity->id,
        ]);

        $this->assertFalse(
            $profile->hasValidActivity()
        );

        $this->assertFalse(
            $profile->isOperational()
        );
    }

    public function test_duplicate_supplier_profile_is_rejected(): void
    {
        $this->assertDuplicateProfileRejected(
            SupplierProfile::class,
            'supplier'
        );
    }

    public function test_duplicate_nursery_profile_is_rejected(): void
    {
        $this->assertDuplicateProfileRejected(
            NurseryProfile::class,
            'nursery'
        );
    }

    public function test_duplicate_service_profile_is_rejected(): void
    {
        $this->assertDuplicateProfileRejected(
            ServiceProviderProfile::class,
            'service_provider'
        );
    }

    private function assertDuplicateProfileRejected(
        string $modelClass,
        string $activityCode
    ): void {
        $activity = $this->createTestPartnerActivity(
            $this->createIndividualTestPartner(),
            $this->createTestActivity($activityCode)
        );

        $first = new $modelClass();

        $first->forceFill([
            'partner_activity_id' => $activity->id,
        ])->save();

        try {
            $second = new $modelClass();

            $second->forceFill([
                'partner_activity_id' => $activity->id,
            ])->save();

            $this->fail(
                'Duplicate activity profile was accepted.'
            );
        } catch (QueryException $exception) {
            $this->assertSame(
                1062,
                (int) $exception->errorInfo[1]
            );
        }
    }
}