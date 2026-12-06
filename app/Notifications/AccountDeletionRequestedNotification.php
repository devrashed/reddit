<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Acknowledges a member's account deletion request. Synchronous, like the other account emails.
 */
class AccountDeletionRequestedNotification extends Notification
{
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
            ->subject('We received your account deletion request')
            ->greeting('Hello '.($notifiable->name ?? 'there').',')
            ->line('We received your request to delete your '.config('app.name').' account.')
            ->line('Your account has not been deleted. An administrator must review the request first, and we will email you the decision.')
            ->line('You can cancel the request while it is pending from your account page.')
            ->action('View request', route('account.deletion.show'))
            ->salutation('Regards, '.config('app.name'));
    }
}
