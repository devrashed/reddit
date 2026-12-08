# Production Deployment

## Steps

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

```env
APP_ENV=production
APP_DEBUG=false
```

Configure database and AI provider values. The AI provider can also be saved through Admin Settings;
the API key is encrypted at rest.

## Scheduler and queue

Two scheduled tasks are required (subscription expiry and expiry reminders). Add the cron entry from
`docs/SCHEDULER.md` and verify:

```bash
php artisan schedule:list
php artisan queue:failed
```

`schedule:list` should show `subscriptions:expire-overdue` and `subscriptions:send-expiry-reminders`. No queue
worker is needed: emails are sent synchronously. Production email setup and the full deployment checklist are in
`docs/EMAIL_NOTIFICATIONS.md`.

## Verification

- Login and admin access
- Subreddit management
- JSON Import
- Reddit Posts dashboard and details
- Settings save/reveal behavior
- Manual DeepSeek analysis and saved report
