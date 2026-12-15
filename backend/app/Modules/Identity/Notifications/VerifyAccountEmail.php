<?php

namespace App\Modules\Identity\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class VerifyAccountEmail extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute(
            'api.v1.auth.email.verify',
            now()->addMinutes(60),
            [
                'publicId' => $notifiable->public_id,

                'hash' => sha1(
                    $notifiable->email
                ),
            ]
        );

        return (new MailMessage)
            ->subject('KHADRA — Verify Your Email')
            ->greeting('Welcome to KHADRA!')
            ->line('Thank you for creating your account.')
            ->line('Please verify your email address to activate your account.')
            ->action('Verify Email Address', $url)
            ->line('This verification link expires in 60 minutes.')
            ->line('If you did not create this account, you can ignore this email.');
    }
}