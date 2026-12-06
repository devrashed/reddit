<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class SubscriptionExpiredNotification extends SubscriptionMailNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return $this->message($notifiable, 'Your subscription has expired')
            ->line('Your subscription has expired and your member access is now paused.')
            ->line($this->packageLine())
            ->line('To restore access, contact the administrator about renewing.')
            ->action('View billing', route('billing'));
    }
}
