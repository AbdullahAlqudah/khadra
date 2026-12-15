<?php

namespace Tests\Unit;

use App\Models\User;
use App\Modules\Identity\Verification\Services\ExpertEligibilityService;
use App\Shared\Models\Professional\ExpertProfile;
use Mockery;
use Tests\TestCase;

class ExpertProfileEligibilityContractTest extends TestCase
{
    private function profile(array $overrides = []): ExpertProfile
    {
        $profile = new ExpertProfile();

        $profile->forceFill(array_merge([
            'status' => 'active',
            'verification_status' => 'verified',
            'is_public' => true,
            'offers_online_consultations' => true,
            'offers_field_consultations' => true,
        ], $overrides));

        $profile->setRelation('user', new User());

        return $profile;
    }

    public function test_ineligible_expert_is_not_operational(): void
    {
        $service = Mockery::mock(ExpertEligibilityService::class);

        $service->shouldReceive('isEligible')
            ->once()
            ->andReturn(false);

        $this->app->instance(ExpertEligibilityService::class, $service);

        $this->assertFalse($this->profile()->isOperational());
    }

    public function test_eligible_expert_is_operational(): void
    {
        $service = Mockery::mock(ExpertEligibilityService::class);

        $service->shouldReceive('isEligible')
            ->once()
            ->andReturn(true);

        $this->app->instance(ExpertEligibilityService::class, $service);

        $this->assertTrue($this->profile()->isOperational());
    }

    public function test_private_expert_is_hidden(): void
    {
        $profile = $this->profile(['is_public' => false]);

        $this->assertFalse($profile->canAppearInDirectory());
        $this->assertFalse($profile->canOfferOnlineConsultations());
        $this->assertFalse($profile->canOfferFieldConsultations());
    }

    public function test_unverified_expert_is_hidden(): void
    {
        $profile = $this->profile([
            'verification_status' => 'unverified',
        ]);

        $this->assertFalse($profile->isOperational());
        $this->assertFalse($profile->canAppearInDirectory());
    }

    public function test_suspended_expert_is_hidden(): void
    {
        $profile = $this->profile(['status' => 'suspended']);

        $this->assertFalse($profile->isOperational());
        $this->assertFalse($profile->canAppearInDirectory());
    }

    public function test_directory_uses_central_publication_policy(): void
    {
        $service = Mockery::mock(ExpertEligibilityService::class);

        $service->shouldReceive('canPublish')
            ->once()
            ->andReturn(false);

        $this->app->instance(ExpertEligibilityService::class, $service);

        $this->assertFalse(
            $this->profile()->canAppearInDirectory()
        );
    }

    public function test_online_consultation_uses_central_policy(): void
    {
        $service = Mockery::mock(ExpertEligibilityService::class);

        $service->shouldReceive('canOfferOnlineConsultations')
            ->once()
            ->andReturn(false);

        $this->app->instance(ExpertEligibilityService::class, $service);

        $this->assertFalse(
            $this->profile()->canOfferOnlineConsultations()
        );
    }

    public function test_field_consultation_uses_central_policy(): void
    {
        $service = Mockery::mock(ExpertEligibilityService::class);

        $service->shouldReceive('canOfferFieldConsultations')
            ->once()
            ->andReturn(true);

        $this->app->instance(ExpertEligibilityService::class, $service);

        $this->assertTrue(
            $this->profile()->canOfferFieldConsultations()
        );
    }

    public function test_disabled_consultation_modes_are_rejected(): void
    {
        $profile = $this->profile([
            'offers_online_consultations' => false,
            'offers_field_consultations' => false,
        ]);

        $this->assertFalse($profile->canOfferOnlineConsultations());
        $this->assertFalse($profile->canOfferFieldConsultations());
    }

    public function test_missing_user_is_rejected(): void
    {
        $profile = $this->profile();
        $profile->setRelation('user', null);

        $this->assertFalse($profile->isOperational());
        $this->assertFalse($profile->canAppearInDirectory());
        $this->assertFalse($profile->canOfferOnlineConsultations());
        $this->assertFalse($profile->canOfferFieldConsultations());
    }
}