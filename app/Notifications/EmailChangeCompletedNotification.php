<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent (synchronously, on demand) to the PREVIOUS address once an email change is confirmed.
 */
class EmailChangeCompletedNotification extends Notification
{
    public function __construct(private readonly string $name, private readonly string $newEmail) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $contactEmail = (string) (config('admin.email') ?: config('mail.from.address'));

        return (new MailMessage)
            ->subject('Your account email address was changed')
            ->greeting('Hello '.$this->name.',')
            ->line('The email address on your '.config('app.name').' account was changed to '.$this->newEmail.'.')
            ->line('If you did not make this change, contact '.$contactEmail.' immediately.')
            ->salutation('Regards, '.config('app.name'));
    }
}
