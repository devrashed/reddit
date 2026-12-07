<?php

namespace App\Console\Commands;

use App\Services\Subscriptions\SubscriptionNotifier;
use Illuminate\Console\Command;

class SendSubscriptionExpiryReminders extends Command
{
    protected $signature = 'subscriptions:send-expiry-reminders';

    protected $description = 'Email members whose active subscription expires in 7, 3 or 1 day(s)';

    public function handle(SubscriptionNotifier $notifier): int
    {
        $count = $notifier->sendExpiryReminders();

        $this->info("{$count} expiry reminder(s) sent.");

        return self::SUCCESS;
    }
}
