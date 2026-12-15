<?php

namespace App\Modules\Identity\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetAccountPassword extends Notification
{
    public function __construct(
        private readonly string $token
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = rtrim(
            config('app.frontend_url', 'http://localhost:5173'),
            '/'
        ) . '/auth/reset-password?' . http_build_query([
            'token' => $this->token,
            'email' => $notifiable->email,
        ]);

        return (new MailMessage)
            ->subject('KHADRA — Reset Your Password')
            ->greeting('Password Reset Request')
            ->line('We received a request to reset your account password.')
            ->action('Reset Password', $url)
            ->line(
                'This link expires in ' .
                config('auth.passwords.users.expire', 60) .
                ' minutes.'
            )
            ->line('If you did not request a password reset, ignore this email.');
    }
}
