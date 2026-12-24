<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\Notifications\ResetAccountPassword;
use App\Modules\Identity\Notifications\VerifyAccountEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

final class IntegrationNotificationTransportTest extends TestCase
{
    public function test_real_notification_templates_render_to_memory_without_smtp(): void
    {
        config([
            'mail.default' => 'array',
            'mail.mailers.array.transport' => 'array',
            'mail.from.address' => 'noreply@khadra.test',
            'mail.from.name' => 'Khadra Test',
            'app.frontend_url' => 'https://khadra.test',
        ]);

        $user = new User();
        $user->forceFill([
            'public_id' => (string) Str::ulid(),
            'name' => 'Synthetic Recipient',
            'email' => 'recipient@khadra.test',
        ]);

        $verify = new VerifyAccountEmail();
        $reset = new ResetAccountPassword('synthetic-reset-token');
        $link = $verify->toMail($user)->actionUrl;
        self::assertTrue(URL::hasValidSignature(Request::create($link)));
        self::assertStringContainsString('/auth/reset-password?', $reset->toMail($user)->actionUrl);

        $transport = Mail::mailer('array')->getSymfonyTransport();
        $transport->flush();
        Notification::sendNow($user, $verify);
        Notification::sendNow($user, $reset);

        $messages = $transport->messages();
        self::assertCount(2, $messages);
        foreach ($messages as $message) {
            $email = $message->getOriginalMessage();
            self::assertSame('recipient@khadra.test', $email->getTo()[0]->getAddress());
            self::assertSame('noreply@khadra.test', $email->getFrom()[0]->getAddress());
        }
    }
}
