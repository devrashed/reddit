# Scheduler Setup

The only registered scheduled task is the subscription expiration check:

```text
0 * * * *  php artisan subscriptions:expire-overdue
```

Verify:

```bash
php artisan schedule:list
```

Expected output includes:

```text
0 * * * *  php artisan subscriptions:expire-overdue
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
