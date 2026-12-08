<?php

namespace App\Notifications;

use App\Models\Subscription;
use Illuminate\Notifications\Messages\MailMessage;

class SubscriptionStatusNotification extends SubscriptionMailNotification
{
    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const CANCELLED = 'cancelled';

    public const RENEWED = 'renewed';

    public function __construct(Subscription $subscription, public readonly string $event)
    {
        parent::__construct($subscription);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = match ($this->event) {
            self::APPROVED => $this->message($notifiable, 'Your subscription has been approved')
                ->line('Your subscription request was approved and your access is active.')
                ->line($this->packageLine())
                ->line($this->accessLine())
                ->action('Open dashboard', route('dashboard')),
            self::RENEWED => $this->message($notifiable, 'Your subscription has been renewed')
                ->line('Your subscription was renewed by an administrator.')
                ->line($this->packageLine())
                ->line($this->accessLine())
                ->action('Open dashboard', route('dashboard')),
            self::REJECTED => $this->message($notifiable, 'Your subscription request was not approved')
                ->line('Your subscription request was not approved.')
                ->line($this->packageLine())
                ->action('View billing', route('billing')),
            default => $this->message($notifiable, 'Your subscription has been cancelled')
                ->line('Your subscription has been cancelled.')
                ->line($this->packageLine())
                ->action('View billing', route('billing')),
        };

        $contact = (string) (config('admin.email') ?: config('mail.from.address'));

        return $mail->line('Questions? Contact '.$contact.'.');
    }
}
