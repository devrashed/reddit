<?php

namespace App\Notifications;

use App\Models\MemberDataExport;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the member their export is ready. Links to the signed-in page only: no file, no contents,
 * no direct download URL.
 */
class MemberDataExportReadyNotification extends Notification
{
    public function __construct(public readonly MemberDataExport $export) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your data export is ready')
            ->greeting('Hello '.($notifiable->name ?? 'there').',')
            ->line('The copy of your account data you requested is ready.')
            ->line('Sign in and download it from your account page before '.$this->export->expires_at->format('d M Y, H:i').'. After that it is deleted.')
            ->action('Open data export', route('account.export.show'))
            ->line('If you did not request this, change your password and contact support.')
            ->salutation('Regards, '.config('app.name'));
    }
}
