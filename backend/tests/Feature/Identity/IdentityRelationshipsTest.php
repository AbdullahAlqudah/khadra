<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use App\Modules\Identity\Models\UserPreference;
use App\Modules\Identity\Models\UserSecuritySetting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class IdentityRelationshipsTest extends TestCase
{
    use DatabaseTransactions;

    private function createUser(): User
    {
        $user = new User();

        $user->forceFill([
            'name' => 'KHADRA Identity Test',
            'email' => Str::uuid() . '@example.com',
            'password' => 'TestPassword123!',
            'status' => 'active',
        ]);

        $user->save();

        return $user;
    }

    /*
    |--------------------------------------------------------------------------
    | User Preferences
    |--------------------------------------------------------------------------
    */

    public function test_user_can_have_preferences(): void
    {
        $user = $this->createUser();

        $preference = new UserPreference();

        $preference->forceFill([
            'user_id' => $user->id,
            'timezone' => 'Asia/Amman',
            'theme' => 'light',
            'email_notifications' => true,
            'sms_notifications' => false,
            'push_notifications' => true,
        ]);

        $preference->save();

        $this->assertNotNull(
            $user->fresh()->preference
        );

        $this->assertTrue(
            $user->fresh()->preference->is($preference)
        );

        $this->assertTrue(
            $preference->user->is($user)
        );
    }

    public function test_user_preferences_casts_are_correct(): void
    {
        $preference = new UserPreference();

        $preference->forceFill([
            'email_notifications' => 1,
            'sms_notifications' => 0,
            'push_notifications' => 1,
            'preferences' => [
                'dashboard_layout' => 'grid',
            ],
        ]);

        $this->assertTrue(
            $preference->email_notifications
        );

        $this->assertFalse(
            $preference->sms_notifications
        );

        $this->assertTrue(
            $preference->push_notifications
        );

        $this->assertIsArray(
            $preference->preferences
        );

        $this->assertSame(
            'grid',
            $preference->preferences['dashboard_layout']
        );
    }

    /*
    |--------------------------------------------------------------------------
    | User Security Settings
    |--------------------------------------------------------------------------
    */

    public function test_user_can_have_security_settings(): void
    {
        $user = $this->createUser();

        $security = new UserSecuritySetting();

        $security->forceFill([
            'user_id' => $user->id,
            'login_notifications' => true,
        ]);

        $security->save();

        $this->assertNotNull(
            $user->fresh()->securitySetting
        );

        $this->assertTrue(
            $user->fresh()->securitySetting->is($security)
        );

        $this->assertTrue(
            $security->user->is($user)
        );
    }

    public function test_two_factor_secret_is_encrypted(): void
    {
        $secret = 'KHADRA-TEST-SECRET';

        $security = new UserSecuritySetting();

        $security->forceFill([
            'two_factor_secret' => $secret,
        ]);

        $raw = $security->getAttributes();

        $this->assertNotSame(
            $secret,
            $raw['two_factor_secret']
        );

        $this->assertSame(
            $secret,
            $security->two_factor_secret
        );
    }

    public function test_recovery_codes_are_encrypted(): void
    {
        $codes = [
            'test-recovery-code-1',
            'test-recovery-code-2',
        ];

        $security = new UserSecuritySetting();

        $security->forceFill([
            'two_factor_recovery_codes' => $codes,
        ]);

        $raw = $security->getAttributes();

        $this->assertIsString(
            $raw['two_factor_recovery_codes']
        );

        $this->assertStringNotContainsString(
            $codes[0],
            $raw['two_factor_recovery_codes']
        );

        $this->assertSame(
            $codes,
            $security->two_factor_recovery_codes
        );
    }

    public function test_two_factor_is_disabled_without_confirmation(): void
    {
        $security = new UserSecuritySetting();

        $security->forceFill([
            'two_factor_secret' => 'TEST-SECRET',
            'two_factor_confirmed_at' => null,
        ]);

        $this->assertFalse(
            $security->hasTwoFactorEnabled()
        );
    }

    public function test_two_factor_is_enabled_after_confirmation(): void
    {
        $security = new UserSecuritySetting();

        $security->forceFill([
            'two_factor_secret' => 'TEST-SECRET',
            'two_factor_confirmed_at' => now(),
        ]);

        $this->assertTrue(
            $security->hasTwoFactorEnabled()
        );
    }

    public function test_security_secrets_are_hidden(): void
    {
        $security = new UserSecuritySetting();

        $security->forceFill([
            'two_factor_secret' => 'TEST-SECRET',
            'two_factor_recovery_codes' => [
                'TEST-CODE',
            ],
        ]);

        $data = $security->toArray();

        $this->assertArrayNotHasKey(
            'two_factor_secret',
            $data
        );

        $this->assertArrayNotHasKey(
            'two_factor_recovery_codes',
            $data
        );
    }

    public function test_security_attributes_are_protected(): void
    {
        $security = new UserSecuritySetting();

        foreach (
            [
                'user_id',
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
                'password_changed_at',
            ] as $attribute
        ) {
            $this->assertFalse(
                $security->isFillable($attribute)
            );
        }

        $this->assertTrue(
            $security->isFillable('login_notifications')
        );
    }
}
