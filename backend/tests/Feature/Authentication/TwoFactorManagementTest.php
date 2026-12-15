<?php

namespace Tests\Feature\Authentication;

use App\Modules\Identity\Services\RecoveryCodeService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PragmaRX\Google2FA\Google2FA;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\TestCase;

class TwoFactorManagementTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesAuthenticationTestData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureAuthenticationRequests();
    }

    public function test_guest_cannot_access_two_factor_settings(): void
    {
        $this->getJson('/api/v1/auth/two-factor/status')
            ->assertUnauthorized();
    }

    public function test_two_factor_is_disabled_by_default(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertOk();

        $this->getJson('/api/v1/auth/two-factor/status')
            ->assertOk()
            ->assertJsonPath('data.enabled', false)
            ->assertJsonPath('data.pending_confirmation', false);
    }

    public function test_user_can_start_two_factor_setup(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertOk();

        $this->postJson('/api/v1/auth/two-factor/setup', [
            'password' => self::TEST_PASSWORD,
        ])
            ->assertOk()
            ->assertJsonPath('data.confirmation_required', true)
            ->assertJsonStructure([
                'data' => [
                    'secret',
                    'provisioning_uri',
                    'expires_at',
                ],
            ]);

        $security = $user->securitySetting()->firstOrFail();

        $this->assertTrue(
            $security->hasPendingTwoFactorSetup()
        );

        $this->assertFalse(
            $security->hasTwoFactorEnabled()
        );
    }

    public function test_setup_requires_correct_password(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertOk();

        $this->postJson('/api/v1/auth/two-factor/setup', [
            'password' => 'IncorrectPassword!',
        ])->assertUnprocessable();

        $this->assertFalse(
            $user->securitySetting()
                ->whereNotNull('two_factor_secret')
                ->exists()
        );
    }

    public function test_user_can_confirm_two_factor_setup(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertOk();

        $response = $this->postJson(
            '/api/v1/auth/two-factor/setup',
            ['password' => self::TEST_PASSWORD]
        )->assertOk();

        $secret = $response->json('data.secret');

        $code = app(Google2FA::class)
            ->getCurrentOtp($secret);

        $this->postJson('/api/v1/auth/two-factor/confirm', [
            'password' => self::TEST_PASSWORD,
            'code' => $code,
        ])
            ->assertOk()
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('data.reauthentication_required', true)
            ->assertJsonCount(8, 'data.recovery_codes');

        $security = $user->securitySetting()->firstOrFail();

        $this->assertTrue(
            $security->hasTwoFactorEnabled()
        );

        $this->assertSame(
            2,
            $security->security_version
        );

        $this->assertGuest('web');
    }

    public function test_expired_setup_cannot_be_confirmed(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertOk();

        $response = $this->postJson(
            '/api/v1/auth/two-factor/setup',
            ['password' => self::TEST_PASSWORD]
        )->assertOk();

        $secret = $response->json('data.secret');

        $this->travel(11)->minutes();

        $code = app(Google2FA::class)
            ->getCurrentOtp($secret);

        $this->postJson('/api/v1/auth/two-factor/confirm', [
            'password' => self::TEST_PASSWORD,
            'code' => $code,
        ])->assertUnprocessable();

        $this->assertFalse(
            $user->securitySetting()
                ->firstOrFail()
                ->hasTwoFactorEnabled()
        );

        $this->travelBack();
    }

    public function test_two_factor_secret_is_encrypted(): void
    {
        $user = $this->createAuthenticationUser();

        $security = $this->createTwoFactorSettings($user);

        $this->assertNotSame(
            $security->two_factor_secret,
            $security->getRawOriginal('two_factor_secret')
        );

        $this->assertArrayNotHasKey(
            'two_factor_secret',
            $security->toArray()
        );
    }

    public function test_user_can_disable_two_factor(): void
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
            'code' => $this->generateCurrentOtp($security),
        ])->assertOk();

        $this->deleteJson('/api/v1/auth/two-factor', [
            'password' => self::TEST_PASSWORD,
            'recovery_code' => $codes[0],
        ])->assertOk();

        $security = $security->fresh();

        $this->assertFalse(
            $security->hasTwoFactorEnabled()
        );

        $this->assertNull($security->two_factor_secret);

        $this->assertNull($security->two_factor_recovery_codes);

        $this->assertSame(2, $security->security_version);

        $this->assertGuest('web');
    }

    public function test_user_can_regenerate_recovery_codes(): void
    {
        $user = $this->createAuthenticationUser();

        $service = app(RecoveryCodeService::class);

        $oldCodes = $service->generate();

        $security = $this->createTwoFactorSettings($user, [
            'two_factor_recovery_codes' =>
                $service->hashCodes($oldCodes),
        ]);

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertStatus(202);

        $this->postJson('/api/v1/auth/two-factor/challenge', [
            'code' => $this->generateCurrentOtp($security),
        ])->assertOk();

        $response = $this->postJson(
            '/api/v1/auth/two-factor/recovery-codes',
            [
                'password' => self::TEST_PASSWORD,
                'recovery_code' => $oldCodes[0],
            ]
        )
            ->assertOk()
            ->assertJsonCount(8, 'data.recovery_codes')
            ->assertJsonPath('data.reauthentication_required', true);

        $newCodes = $response->json('data.recovery_codes');

        $this->assertFalse(
            $service->consume($user, $oldCodes[1])
        );

        $this->assertTrue(
            $service->consume($user, $newCodes[0])
        );

        $this->assertGuest('web');
    }

    public function test_setup_response_cannot_be_cached(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertOk();

        $response = $this->postJson(
            '/api/v1/auth/two-factor/setup',
            ['password' => self::TEST_PASSWORD]
        )->assertOk();

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control', '')
        );
    }
}