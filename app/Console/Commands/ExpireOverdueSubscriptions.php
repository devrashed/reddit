<?php

namespace App\Console\Commands;

use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Console\Command;

class ExpireOverdueSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire-overdue';

    protected $description = 'Mark active subscriptions whose expiry date has passed as expired';

    public function handle(SubscriptionService $service): int
    {
        $count = $service->expireOverdue();

        $this->info("{$count} overdue subscription(s) marked as expired.");

        return self::SUCCESS;
    }
}
