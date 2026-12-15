<?php

namespace Tests\Feature\Authentication;

use App\Modules\Identity\Services\RecoveryCodeService;
use App\Modules\Identity\Services\SessionSecurityService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\TestCase;

class TwoFactorChallengeTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesAuthenticationTestData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureAuthenticationRequests();
    }

    public function test_valid_otp_completes_login(): void
    {
        $user = $this->createAuthenticationUser();

        $security = $this->createTwoFactorSettings($user);

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertStatus(202);

        $this->assertGuest('web');

        $this->postJson('/api/v1/auth/two-factor/challenge', [
            'code' => $this->generateCurrentOtp($security),
        ])
            ->assertOk()
            ->assertJsonPath('data.two_factor_required', false)
            ->assertJsonPath('data.user.email', $user->email);

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_challenge_requires_pending_login(): void
    {
        $this->postJson('/api/v1/auth/two-factor/challenge', [
            'code' => '123456',
        ])->assertUnprocessable();

        $this->assertGuest('web');
    }

    public function test_invalid_otp_is_rejected(): void
    {
        $user = $this->createAuthenticationUser();

        $this->createTwoFactorSettings($user);

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertStatus(202);

        $this->postJson('/api/v1/auth/two-factor/challenge', [
            'code' => 'abcdef',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');

        $this->assertGuest('web');
    }

    public function test_expired_challenge_is_rejected(): void
    {
        $user = $this->createAuthenticationUser();

        $security = $this->createTwoFactorSettings($user);

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertStatus(202);

        $this->travel(6)->minutes();

        $this->postJson('/api/v1/auth/two-factor/challenge', [
            'code' => $this->generateCurrentOtp($security),
        ])->assertUnprocessable();

        $this->assertGuest('web');

        $this->travelBack();
    }

    public function test_password_change_invalidates_challenge(): void
    {
        $user = $this->createAuthenticationUser();

        $security = $this->createTwoFactorSettings($user);

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertStatus(202);

        $user->forceFill([
            'password' => Hash::make('NewPassword123!'),
        ])->save();

        $this->postJson('/api/v1/auth/two-factor/challenge', [
            'code' => $this->generateCurrentOtp($security),
        ])->assertUnprocessable();

        $this->assertGuest('web');
    }

    public function test_security_version_change_invalidates_challenge(): void
    {
        $user = $this->createAuthenticationUser();

        $security = $this->createTwoFactorSettings($user);

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertStatus(202);

        app(SessionSecurityService::class)
            ->incrementVersion($user);

        $this->postJson('/api/v1/auth/two-factor/challenge', [
            'code' => $this->generateCurrentOtp($security),
        ])->assertUnprocessable();

        $this->assertGuest('web');
    }

    public function test_suspended_user_cannot_complete_challenge(): void
    {
        $user = $this->createAuthenticationUser();

        $security = $this->createTwoFactorSettings($user);

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertStatus(202);

        $user->forceFill([
            'status' => 'suspended',
        ])->save();

        $this->postJson('/api/v1/auth/two-factor/challenge', [
            'code' => $this->generateCurrentOtp($security),
        ])->assertUnprocessable();

        $this->assertGuest('web');
    }

    public function test_recovery_code_completes_login(): void
    {
        $user = $this->createAuthenticationUser();

        $service = app(RecoveryCodeService::class);

        $codes = $service->generate();

        $security = $this->createTwoFactorSettings($user, [
            'two_factor_recovery_codes' =>
                $service->hashCodes($codes),
        ]);

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertStatus(202);

        $this->postJson('/api/v1/auth/two-factor/challenge', [
            'recovery_code' => $codes[0],
        ])->assertOk();

        $this->assertAuthenticatedAs($user, 'web');

        $this->assertCount(
            count($codes) - 1,
            $security->fresh()->two_factor_recovery_codes
        );
    }

    public function test_recovery_code_cannot_be_reused(): void
    {
        $user = $this->createAuthenticationUser();

        $service = app(RecoveryCodeService::class);

        $codes = $service->generate();

        $this->createTwoFactorSettings($user, [
            'two_factor_recovery_codes' =>
                $service->hashCodes($codes),
        ]);

        $this->assertTrue(
            $service->consume($user, $codes[0])
        );

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertStatus(202);

        $this->postJson('/api/v1/auth/two-factor/challenge', [
            'recovery_code' => $codes[0],
        ])->assertUnprocessable();

        $this->assertGuest('web');
    }

    public function test_otp_cannot_be_reused(): void
    {
        $user = $this->createAuthenticationUser();

        $security = $this->createTwoFactorSettings($user);

        $code = $this->generateCurrentOtp($security);

        $service = app(
            \App\Modules\Identity\Services\TwoFactorAuthenticationService::class
        );

        $this->assertTrue(
            $service->verifyForLogin($user, $code)
        );

        $this->assertFalse(
            $service->verifyForLogin($user, $code)
        );
    }

    public function test_challenge_requires_authentication_code(): void
    {
        $this->postJson('/api/v1/auth/two-factor/challenge', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    public function test_otp_and_recovery_code_cannot_be_submitted_together(): void
    {
        $this->postJson('/api/v1/auth/two-factor/challenge', [
            'code' => '123456',
            'recovery_code' => 'ABCD-EF12-3456-7890',
        ])->assertUnprocessable();
    }
}