<?php

namespace Tests\Support;

use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\Activity;
use App\Modules\Partners\Models\PartnerActivity;
use Illuminate\Support\Str;

trait CreatesPartnerTestData
{
    use CreatesBusinessTestData;

    protected function createTestPartner(
        array $attributes = []
    ): Partner {
        $partner = new Partner();

        $partner->forceFill(array_merge([
            'partner_number' => 'PAR-' . Str::ulid(),
            'partner_type' => 'individual',
            'user_id' => null,
            'organization_id' => null,
            'status' => 'active',
            'verification_status' => 'verified',
            'verified_at' => now(),
        ], $attributes));

        $partner->save();

        return $partner;
    }

    protected function createIndividualTestPartner(): Partner
    {
        return $this->createTestPartner([
            'user_id' => $this->createTestUser()->id,
        ]);
    }

    protected function createOrganizationTestPartner(): Partner
    {
        return $this->createTestPartner([
            'partner_type' => 'organization',
            'organization_id' =>
                $this->createTestOrganization()->id,
        ]);
    }

    protected function createTestActivity(
        string $code,
        array $attributes = []
    ): Activity {
        $activity = Activity::query()
            ->where('code', $code)
            ->first();

        if ($activity === null) {
            $activity = new Activity();

            $activity->forceFill([
                'code' => $code,
                'name_ar' => 'Test Activity',
                'name_en' => 'Test Activity',
                'requires_verification' => true,
                'is_active' => true,
            ]);
        }

        if ($attributes !== []) {
            $activity->forceFill($attributes);
        }

        if (!$activity->exists || $activity->isDirty()) {
            $activity->save();
        }

        return $activity;
    }

    protected function createStrictTestActivity(
        string $code,
        array $attributes = []
    ): Activity {
        $activity = new Activity();

        $activity->forceFill(array_merge([
            'code' => $code,
            'name_ar' => 'Test Activity',
            'name_en' => 'Test Activity',
            'requires_verification' => true,
            'is_active' => true,
        ], $attributes));

        $activity->save();

        return $activity;
    }


    protected function createTestPartnerActivity(
        Partner $partner,
        Activity $activity,
        array $attributes = []
    ): PartnerActivity {
        $partnerActivity = new PartnerActivity();

        $partnerActivity->forceFill(array_merge([
            'partner_id' => $partner->id,
            'activity_id' => $activity->id,
            'status' => 'active',
            'verification_status' => 'verified',
            'approval_status' => 'approved',
            'approved_by_user_id' =>
                $this->createTestUser()->id,
            'approved_at' => now(),
            'suspended_at' => null,
            'license_expires_at' => now()->addYear(),
        ], $attributes));

        $partnerActivity->save();

        return $partnerActivity;
    }
}