<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class SubscriptionRequestReceivedNotification extends SubscriptionMailNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return $this->message($notifiable, 'We received your subscription request')
            ->line('Thanks! Your subscription request is now waiting for administrator review.')
            ->line($this->packageLine())
            ->line('Access is activated manually after the administrator confirms payment. We will email you once it is reviewed.')
            ->action('View billing', route('billing'));
    }
}
