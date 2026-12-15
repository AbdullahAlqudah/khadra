<?php

namespace App\Modules\Organizations\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class OrganizationInvitationNotification extends Notification
{
    public function __construct(
        private readonly string $organizationName,
        private readonly string $token
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = rtrim(
            config('app.frontend_url'),
            '/'
        ) . '/organization-invitations/accept#token='
            . $this->token;

        return (new MailMessage)
            ->subject('KHADRA Organization Invitation')
            ->greeting('Welcome to KHADRA')
            ->line(
                'You have been invited to join '
                . $this->organizationName . '.'
            )
            ->action('Accept Invitation', $url)
            ->line('This invitation expires after 72 hours.')
            ->line(
                'You must sign in using the invited email address.'
            )
            ->line(
                'If you were not expecting this invitation, ignore this email.'
            );
    }
}