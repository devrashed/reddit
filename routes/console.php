<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Both are safe to run repeatedly (state transitions are guarded; emails are de-duplicated by
// subscription_notifications). A 10 minute overlap lock means a killed run cannot block the next ones for a day.
Schedule::command('subscriptions:expire-overdue')
    ->hourly()
    ->withoutOverlapping(10);

Schedule::command('subscriptions:send-expiry-reminders')
    ->hourlyAt(5)
    ->withoutOverlapping(10);

// Deletes expired/failed member data export files and fails crashed exports. Safe to run repeatedly.
Schedule::command('member-exports:cleanup')
    ->hourlyAt(15)
    ->withoutOverlapping(10);

// Processes stored Paddle webhook events (retries with backoff) and activates paid checkouts whose email is
// now verified. Safe to run repeatedly: events are claimed atomically and activation is idempotent.
Schedule::command('paddle:process-webhooks')
    ->everyMinute()
    ->withoutOverlapping(10);

// Expires stale processing checkouts only. Created checkouts are retained for later payment correlation.
Schedule::command('paddle:cleanup-checkouts')
    ->hourlyAt(20)
    ->withoutOverlapping(10);
