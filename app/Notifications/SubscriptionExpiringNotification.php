<?php

namespace App\Notifications;

use App\Models\Subscription;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * $daysBefore is only the dedupe/selection threshold (7, 3 or 1). The wording always comes from the real
 * expires_at, so it can never overstate how much time is left.
 */
class SubscriptionExpiringNotification extends SubscriptionMailNotification
{
    public function __construct(Subscription $subscription, public readonly int $daysBefore)
    {
        parent::__construct($subscription);
    }

    public static function remainingLabel(Subscription $subscription): string
    {
        $seconds = now()->diffInSeconds($subscription->expires_at, false);
        $hours = max(0, (int) round($seconds / 3600));

        return match (true) {
            $seconds < 3600 => 'less than 1 hour',
            $hours < 24 => 'about '.$hours.' '.($hours === 1 ? 'hour' : 'hours'),
            default => 'about '.($days = max(1, (int) round($hours / 24))).' '.($days === 1 ? 'day' : 'days'),
        };
    }

    public function toMail(object $notifiable): MailMessage
    {
        $remaining = self::remainingLabel($this->subscription);
        $expiresAt = $this->subscription->expires_at->format('d M Y, H:i').' ('.config('app.timezone').')';

        return $this->message($notifiable, 'Your subscription expires in '.$remaining)
            ->line('Your subscription will expire in '.$remaining.'.')
            ->line($this->packageLine())
            ->line('Expires on: '.$expiresAt.'.')
            ->line('To keep your access, contact the administrator about renewing before it expires.')
            ->action('View billing', route('billing'));
    }
}
