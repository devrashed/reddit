# Hosting and Deployment Guide

## 1. Choose the scheduler approach from actual hosting capabilities

The application supports both approaches. Do not run both at the same time.

| Capability | Choose |
|---|---|
| VPS/dedicated server with Supervisor/systemd | **Option A: persistent `schedule:work` + persistent queue worker** |
| cPanel/shared hosting with cron but no reliable long-running processes | **Option B: cron `schedule:run` + cron-driven `queue:work --stop-when-empty`** |
| Hosting kills long-running PHP processes | **Option B** |
| No 1-minute cron interval | Use a VPS or a host that supports the required cadence |

The Admin-configured interval in **Settings → Reddit Comments Collection** controls when comment jobs
are dispatched. The hosting trigger must still run every minute for Option B so Laravel can evaluate
the due event.

## 2. Preflight checks

Run on the production server, from the Laravel project root:

```bash
php -v
php artisan --version
php artisan schedule:list
php artisan about
which php
which flock
crontab -l
```

Check:

- PHP CLI is the same PHP version used by the web application.
- `storage/` and `bootstrap/cache/` are writable by the cron/queue user.
- `QUEUE_CONNECTION=database`
- `CACHE_STORE=database` for locks, rate limiting, unique jobs, and scheduler overlap protection.
- Database `cache`, `jobs`, and `failed_jobs` tables exist.
- `DB_QUEUE_RETRY_AFTER` is greater than the comment job timeout.
- Outbound HTTPS access is allowed for the approved Reddit provider and DeepSeek.
- The hosting cron supports every-minute scheduling.

Recommended production values:

```env
APP_ENV=production
APP_DEBUG=false
QUEUE_CONNECTION=database
CACHE_STORE=database
DB_QUEUE_RETRY_AFTER=900
REDDIT_COMMENTS_JOB_TIMEOUT=120
```

## 3. Option A — Persistent Laravel Scheduler

Use only when the host supports a reliable long-running process under Supervisor/systemd.

### Scheduler daemon

```bash
php artisan schedule:work
```

Example Supervisor program:

```ini
[program:reddit-scheduler]
command=/usr/bin/php /var/www/reddit/artisan schedule:work
directory=/var/www/reddit
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/log/reddit-scheduler.log
stopwaitsecs=10
```

The daemon evaluates the Laravel schedule each minute. The comment event cron is rebuilt from the
Admin interval. `schedule:work` must remain running; if it dies, Supervisor/systemd must restart it.

### Queue worker daemon

```ini
[program:reddit-queue]
command=/usr/bin/php /var/www/reddit/artisan queue:work database --sleep=3 --tries=3 --timeout=120
directory=/var/www/reddit
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/log/reddit-queue.log
stopwaitsecs=130
```

After deployment:

```bash
php artisan queue:restart
```

## 4. Option B — cPanel Cron Scheduler

Use when persistent processes are not reliable. The hosting trigger runs every minute, regardless of
the Admin interval.

### Find the correct PHP CLI

In cPanel, use the MultiPHP path, for example:

```bash
/opt/cpanel/ea-php82/root/usr/bin/php
```

or check:

```bash
which php
```

### cPanel Cron entries

```cron
* * * * * cd /home/CPANEL_USER/reddit && /opt/cpanel/ea-php82/root/usr/bin/php artisan schedule:run >> /dev/null 2>&1
* * * * * cd /home/CPANEL_USER/reddit && flock -n /tmp/reddit-queue.lock /opt/cpanel/ea-php82/root/usr/bin/php artisan queue:work --stop-when-empty --tries=3 --timeout=120 --sleep=3 >> /dev/null 2>&1
```

If `flock` is unavailable, use the host's supported lock mechanism. Do not run overlapping queue
workers without protection.

For debugging, redirect to a writable log instead of `/dev/null`:

```cron
* * * * * cd /home/CPANEL_USER/reddit && /opt/cpanel/ea-php82/root/usr/bin/php artisan schedule:run >> /home/CPANEL_USER/reddit/storage/logs/cron-scheduler.log 2>&1
```

The `queue:work --stop-when-empty` worker exits when the queue is empty and cron starts it again on the
next minute. It does not require a permanently running queue daemon.

**Do not run `schedule:work` and the `schedule:run` cron at the same time.**

## 5. Admin interval behavior

Example Admin settings:

```text
Automatic collection: Enabled
Scheduler interval: Every 10 minutes
Waiting time: 1 hour
```

Result:

- cPanel/system cron invokes `schedule:run` every minute.
- Laravel event cron is `*/10 * * * *`.
- `reddit:collect-comments --scheduled` dispatches only when enabled, due, and provider credentials
  are configured.
- Waiting time is applied by the collector eligibility query.
- Manual collection buttons bypass the automatic waiting period and the automatic enabled toggle.

Verify:

```bash
php artisan schedule:list
```

Expected with 10-minute setting:

```text
*/10 * * * * php artisan reddit:collect-comments --scheduled
```

## 6. Deployment sequence

```bash
php artisan down
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan up
php artisan queue:restart
```

Ensure cron/queue workers run as a user with write access to `storage/` and `bootstrap/cache/`.

## 7. Verification

```bash
php artisan schedule:list
php artisan schedule:run
php artisan queue:work --stop-when-empty --tries=3 --timeout=120 --sleep=3
php artisan queue:failed
```

- `schedule:run` should report “No scheduled commands are ready to run” when the interval is not due.
- A manual Collect action should create a queued job.
- Queue worker should process the job and update comments/status.
- Check `storage/logs/laravel.log`, Collection Logs, `jobs`, and `failed_jobs`.

## 8. Local audit result

Current local environment inspected:

- PHP 8.2.4 CLI
- Laravel 12.73
- `QUEUE_CONNECTION=database`
- `CACHE_STORE=database`
- `cache`, `jobs`, and `failed_jobs` tables present
- `schedule:run` and `schedule:work` available
- `queue:work --stop-when-empty` available
- no system crontab
- no persistent queue worker running locally

Local development can use foreground commands. Production must choose Option A or Option B based on
the real host capabilities above.
