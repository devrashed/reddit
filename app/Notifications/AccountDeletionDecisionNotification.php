<?php

namespace App\Notifications;

use App\Enums\AccountDeletionRequestStatus;
use App\Models\AccountDeletionRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountDeletionDecisionNotification extends Notification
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
        $approved = $this->request->status === AccountDeletionRequestStatus::Approved;
        $mail = (new MailMessage)->greeting('Hello '.($notifiable->name ?? 'there').',');

        if ($approved) {
            $mail->subject('Your account deletion request was approved')
                ->line('An administrator approved your account deletion request.')
                ->line('Your account has not been deleted yet. We will contact you when the deletion is carried out.');
        } else {
            $mail->subject('Your account deletion request was declined')
                ->line('An administrator declined your account deletion request. Your account remains active.')
                ->line('Reason: '.$this->request->rejection_reason);
        }

        return $mail->action('View request', route('account.deletion.show'))
            ->salutation('Regards, '.config('app.name'));
    }
}
