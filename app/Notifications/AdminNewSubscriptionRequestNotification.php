<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class AdminNewSubscriptionRequestNotification extends SubscriptionMailNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        $member = $this->subscription->user;

        return $this->message($notifiable, 'New subscription request from '.$member->name)
            ->line('A member has requested a subscription.')
            ->line('Member: '.$member->name.' <'.$member->email.'>')
            ->line($this->packageLine())
            ->action('Review request', route('admin.subscriptions.show', $this->subscription));
    }
}
