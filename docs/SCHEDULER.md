# Scheduler Setup

Registered scheduled tasks:

```text
0 * * * *  php artisan subscriptions:expire-overdue
5 * * * *  php artisan subscriptions:send-expiry-reminders
15 * * * *  php artisan member-exports:cleanup
```

All three run hourly with `withoutOverlapping(10)`: if a run is killed, its lock expires after 10 minutes instead of
Laravel's default of 24 hours, so the next hour still runs.

- `subscriptions:expire-overdue` marks overdue subscriptions as expired and emails each member once.
- `subscriptions:send-expiry-reminders` emails active members 7, 3 and 1 day(s) before expiry. For each
  subscription and expiry date only the closest reminder is sent, and each one at most once. The email states the
  real remaining time and exact expiry date, not the threshold. A renewal with a new expiry date starts a new cycle.
- `member-exports:cleanup` marks member data exports past their download window as `expired`, deletes the files of
  expired and failed exports from private storage, and fails exports stuck in `processing` for 30 minutes. Without it
  expired export files stay on disk (they can still never be downloaded, because expiry is checked on every download);
  run it by hand with `php artisan member-exports:cleanup`.
- The two subscription commands are safe to run repeatedly or late: state changes are guarded and emails are de-duplicated in
  `subscription_notifications`. Deactivated members receive no subscription emails.
- None of the three needs a queue worker. Email failures are logged (`Subscription notification failed.`) and retried on the
  next run; nothing is recorded as sent unless delivery succeeded.

Verify:

```bash
php artisan schedule:list
```

Expected output includes:

```text
0 * * * *  php artisan subscriptions:expire-overdue
5 * * * *  php artisan subscriptions:send-expiry-reminders
15 * * * *  php artisan member-exports:cleanup
```

Run the scheduler locally:

```bash
php artisan schedule:work
```

In production, add the standard Laravel cron entry:

```cron
* * * * * cd /path-to-app && php artisan schedule:run >> /dev/null 2>&1
```

The expiration check is also triggered lazily when an account page, login, or active-subscription route
is loaded, so expired access is not granted even if the scheduler is temporarily unavailable.

Post import, qualification, dashboard, reports, and manual AI analysis do not require a scheduler. No
Reddit collection scheduler is registered.
