<?php

namespace Tests\Feature\Authentication;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesAuthenticationTestData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureAuthenticationRequests();
    }

    public function test_active_user_can_login(): void
    {
        $user = $this->createAuthenticationUser();

        $response = $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        );

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath(
                'data.two_factor_required',
                false
            )
            ->assertJsonPath(
                'data.user.email',
                $user->email
            );

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_invalid_password_is_rejected(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials(
                $user,
                'WrongPassword123!'
            )
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest('web');
    }

    public function test_unknown_email_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'unknown-user@example.com',
            'password' => self::TEST_PASSWORD,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest('web');
    }

    public function test_suspended_user_cannot_login(): void
    {
        $user = $this->createAuthenticationUser([
            'status' => 'suspended',
        ]);

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertUnprocessable();

        $this->assertGuest('web');
    }

    public function test_pending_user_cannot_login(): void
    {
        $user = $this->createAuthenticationUser([
            'status' => 'pending',
        ]);

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertUnprocessable();

        $this->assertGuest('web');
    }

    public function test_login_requires_email(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'password' => self::TEST_PASSWORD,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_login_requires_password(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'test@example.com',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_invalid_email_format_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'invalid-email',
            'password' => self::TEST_PASSWORD,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_two_factor_user_requires_challenge(): void
    {
        $user = $this->createAuthenticationUser();

        $this->createTwoFactorSettings($user);

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )
            ->assertStatus(202)
            ->assertJsonPath(
                'data.two_factor_required',
                true
            )
            ->assertJsonPath('data.user', null);

        $this->assertGuest('web');

        $this->assertNotNull(
            session('auth.pending_login')
        );
    }

    public function test_successful_login_updates_last_login(): void
    {
        $user = $this->createAuthenticationUser([
            'last_login_at' => null,
        ]);

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertOk();

        $this->assertNotNull(
            $user->fresh()->last_login_at
        );
    }

    public function test_successful_login_creates_security_event(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertOk();

        $this->assertDatabaseHas('security_events', [
            'user_id' => $user->getKey(),

            'event_type' => 'auth.login.success',

            'outcome' => 'success',
        ]);
    }

    public function test_failed_login_creates_security_event(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials(
                $user,
                'WrongPassword123!'
            )
        )->assertUnprocessable();

        $this->assertDatabaseHas('security_events', [
            'user_id' => $user->getKey(),

            'event_type' => 'auth.login.failed',

            'outcome' => 'failed',
        ]);
    }
}