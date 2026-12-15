<?php

namespace Tests\Unit;

use App\Modules\Identity\Notifications\ResetAccountPassword;
use App\Modules\Organizations\Notifications\OrganizationInvitationNotification;
use Tests\TestCase;

class AccountNotificationLinksTest extends TestCase
{
    public function test_password_reset_email_targets_the_react_route(): void
    {
        config(['app.frontend_url' => 'https://khadra.example/']);
        $recipient = (object) ['email' => 'grower+test@example.test'];

        $mail = (new ResetAccountPassword('reset-token'))->toMail($recipient);

        $this->assertSame('/auth/reset-password', parse_url($mail->actionUrl, PHP_URL_PATH));
        parse_str(parse_url($mail->actionUrl, PHP_URL_QUERY), $query);
        $this->assertSame(['token' => 'reset-token', 'email' => $recipient->email], $query);
    }

    public function test_invitation_email_keeps_its_token_in_the_fragment(): void
    {
        config(['app.frontend_url' => 'https://khadra.example']);
        $token = str_repeat('a', 64);

        $mail = (new OrganizationInvitationNotification('Khadra Farm', $token))->toMail(new \stdClass());

        $this->assertSame(
            "https://khadra.example/organization-invitations/accept#token={$token}",
            $mail->actionUrl
        );
    }
}
