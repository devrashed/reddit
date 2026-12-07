<?php

namespace App\Notifications;

use App\Models\Subscription;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Shared layout for subscription emails. Synchronous on purpose (no worker on shared hosting).
 */
abstract class SubscriptionMailNotification extends Notification
{
    public function __construct(public readonly Subscription $subscription) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    protected function message(object $notifiable, string $subject): MailMessage
    {
        return (new MailMessage)
            ->subject($subject)
            ->greeting('Hello '.($notifiable->name ?? 'there').',')
            ->salutation('Regards, '.config('app.name'));
    }

    protected function packageLine(): string
    {
        $package = $this->subscription->package;

        return 'Package: '.$package->name.' ('.$package->formattedPrice().', '.$package->billingLabel().')';
    }

    protected function accessLine(): string
    {
        $expiresAt = $this->subscription->expires_at;

        return $expiresAt === null
            ? 'Access: Lifetime, no expiry.'
            : 'Access valid until: '.$expiresAt->format('d M Y').'.';
    }
}
