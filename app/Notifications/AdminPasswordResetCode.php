<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminPasswordResetCode extends Notification
{
    public function __construct(private readonly string $code) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('admin.password_reset.mail_subject'))
            ->line(__('admin.password_reset.mail_line'))
            ->line($this->code)
            ->line(__('admin.password_reset.mail_expiry', ['minutes' => intdiv((int) config('auth_otp.expires_in'), 60)]));
    }
}
