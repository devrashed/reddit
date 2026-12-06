<?php

namespace App\Notifications;

use App\Models\AccountDeletionRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminAccountDeletionRequestNotification extends Notification
{
    public function __construct(public readonly AccountDeletionRequest $request) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $member = $this->request->user;

        return (new MailMessage)
            ->subject('New account deletion request')
            ->greeting('Hello '.($notifiable->name ?? 'there').',')
            ->line('A member asked to delete their account: '.($member?->name ?? 'Unknown').' ('.($member?->email ?? 'unknown').').')
            ->action('Review request', route('admin.account-deletions.show', $this->request))
            ->salutation('Regards, '.config('app.name'));
    }
}
