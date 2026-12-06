<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MemberDataExportFailedNotification extends Notification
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
            ->subject('Your data export could not be created')
            ->greeting('Hello '.($notifiable->name ?? 'there').',')
            ->line('We could not create your data export. Please try again from your account page.')
            ->action('Open data export', route('account.export.show'))
            ->salutation('Regards, '.config('app.name'));
    }
}
