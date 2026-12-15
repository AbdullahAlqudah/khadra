<?php

namespace Tests\Feature\Authentication;

use App\Modules\Identity\Services\SessionSecurityService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesAuthenticationTestData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureAuthenticationRequests();
    }

    public function test_guest_cannot_access_me_endpoint(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_access_me(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertOk();

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_login_creates_security_fingerprint(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )
            ->assertOk()
            ->assertSessionHas('auth.security_fingerprint');
    }

    public function test_logout_terminates_session(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertOk();

        $this->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertGuest('web');

        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_security_version_change_invalidates_session(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertOk();

        app(SessionSecurityService::class)
            ->incrementVersion($user);

        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->assertGuest('web');
    }

    public function test_password_change_invalidates_session(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertOk();

        $user->forceFill([
            'password' => Hash::make('NewPassword123!'),
        ])->save();

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_suspended_account_loses_session_access(): void
    {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertOk();

        $user->forceFill([
            'status' => 'suspended',
        ])->save();

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_sensitive_response_is_not_cacheable(): void
    {
        $user = $this->createAuthenticationUser();

        $response = $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        );

        $response->assertOk();

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control', '')
        );
    }
}