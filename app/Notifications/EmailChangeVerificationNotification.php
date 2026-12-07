<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent (synchronously, on demand) to the NEW address of a pending email change.
 */
class EmailChangeVerificationNotification extends Notification
{
    public function __construct(private readonly string $name, private readonly string $token) {}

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
            ->subject('Confirm your new email address')
            ->greeting('Hello '.$this->name.',')
            ->line('Confirm this address to use it for your '.config('app.name').' account.')
            ->action('Confirm new email', route('account.email.confirm', ['token' => $this->token]))
            ->line('This link expires in 60 minutes and can be used once. You must be signed in to confirm.')
            ->line('If you did not request this change, ignore this email. Your account email will not change.')
            ->salutation('Regards, '.config('app.name'));
    }
}
