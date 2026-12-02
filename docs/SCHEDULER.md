# Scheduler Setup

No scheduled tasks are registered. `routes/console.php` contains no schedule entries.

Verify:

```bash
php artisan schedule:list
```

Expected:

```text
No scheduled tasks have been defined.
```

Post import, qualification, dashboard, reports, and manual AI analysis do not require a scheduler or cron.
