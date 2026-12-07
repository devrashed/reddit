# Queue Setup

No application jobs are queued. Queue infrastructure is retained but is not required for post import,
qualification, dashboard, reports, or manual AI analysis.

Optional worker command:

```bash
php artisan queue:work --tries=3 --timeout=120 --sleep=3
```

No comment collection jobs exist.
