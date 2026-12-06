<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent on demand to the member's original address after the anonymisation has committed.
 * The address is not stored anywhere afterwards. No links: the account can no longer sign in.
 */
class AccountDeletionCompletedNotification extends Notification
{
    public function __construct(private readonly string $name) {}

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
            ->subject('Your account has been deleted')
            ->greeting('Hello '.$this->name.',')
            ->line('As you requested, your '.config('app.name').' account has been deleted. Your personal details were removed and you can no longer sign in.')
            ->line('Some records, such as billing history, are kept without your personal details.')
            ->salutation('Regards, '.config('app.name'));
    }
}
