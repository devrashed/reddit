<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountStatusChangedNotification extends Notification
{
    public function __construct(public readonly bool $isActive) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $status = $this->isActive ? 'activated' : 'deactivated';
        $contactEmail = (string) (config('admin.email') ?: config('mail.from.address'));

        $message = (new MailMessage)
            ->subject('Your Opportunity Radar account has been '.$status)
            ->greeting('Hello '.($notifiable->name ?? 'there').',')
            ->line('Your Opportunity Radar account has been '.$status.' by an administrator.');

        if ($this->isActive) {
            $message
                ->line('You can now sign in and use the features available to your account.')
                ->action('Sign in', route('register', ['tab' => 'login']));
        } else {
            $message
                ->line('You will not be able to sign in while your account is deactivated.')
                ->line('If you believe this was a mistake, please contact the administrator.')
                ->action('Contact support', 'mailto:'.$contactEmail);
        }

        return $message
            ->line('If you have any questions, contact '.$contactEmail.'.')
            ->salutation('Regards, '.config('app.name'));
    }
}
