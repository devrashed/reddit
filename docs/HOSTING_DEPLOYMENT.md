# Hosting and Deployment

## Requirements

- PHP 8.2+
- MySQL 8+ / MariaDB with `utf8mb4`
- Composer 2
- Writable `storage/` and `bootstrap/cache/`
- Outbound HTTPS access only for the manually triggered DeepSeek provider

No Laravel scheduler or queue worker is required for the current post-only workflow.

## Deployment

```bash
php artisan down
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan up
```

## Environment

Recommended production values:

```env
APP_ENV=production
APP_DEBUG=false
QUEUE_CONNECTION=database
CACHE_STORE=database
```

Queue/cache configuration may remain, but no application jobs are scheduled or queued.

## CA bundle

If PHP cURL reports an invalid trust store, set a valid CA file:

```env
APP_CA_BUNDLE=/path/to/cacert.pem
```

Then clear config/cache and restart PHP-FPM/Apache.

## Verification

```bash
php artisan migrate:status
php artisan route:list
php artisan schedule:list
php artisan test
```

`schedule:list` should show `subscriptions:expire-overdue` and `subscriptions:send-expiry-reminders` (see
`docs/SCHEDULER.md` and `docs/EMAIL_NOTIFICATIONS.md`).
