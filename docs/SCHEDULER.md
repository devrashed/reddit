# Scheduler Setup

Choose one hosting approach:

- **VPS/dedicated:** persistent `php artisan schedule:work` under Supervisor/systemd.
- **cPanel/shared hosting:** cPanel cron invoking `php artisan schedule:run` every minute.

Do not run both at the same time. Full setup examples are in
[Hosting and Deployment](HOSTING_DEPLOYMENT.md).

With cPanel cron, the system cron must invoke `schedule:run` every minute. Laravel loads the console
schedule every minute and builds the comment collection event's cron expression from the latest
database interval:

```bash
php artisan schedule:list
```

The event is not registered when automatic collection is disabled. The command also rechecks the latest
database settings before dispatching:

- Automatic collection **Enabled / Disabled**
- Scheduler dispatch interval: 1, 5, 10, 15, 30 minutes, 1, 2, or 6 hours
- Post-import waiting time: immediately, 15/30 minutes, 1/2/6/12/24 hours

Change these under **Admin → Settings → Reddit Comments Collection**. No code change or config cache
change is required. The automatic event is skipped when Reddit API credentials are not configured.

The scheduler command does not call Reddit. It only dispatches queue jobs when enabled and due. A queue
worker must be running to process them.

## Required Cron Entry

```cron
* * * * * cd /path-to-app && php artisan schedule:run >> /dev/null 2>&1
```

## Manual Dispatch

Manual collection is independent of the automatic enabled state:

```bash
php artisan reddit:collect-comments
php artisan reddit:collect-comments --limit=10
php artisan reddit:collect-comments --post=123 --refresh
```

No Reddit listing/post scraping task is scheduled. Only comment collection job dispatch runs here.

## Pending Post Rechecking

Pending posts are re-evaluated locally on demand:

```bash
php artisan reddit:recheck-pending-posts
```

This command performs database-only qualification checks and never contacts Reddit.

## Shared Hosting

Use the cron entry above and run a queue worker from Supervisor/systemd or the queue cron fallback.
The command uses overlap protection and per-post cache locks.
