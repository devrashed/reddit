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

No scheduled tasks or application jobs are required for the current workflow. Verify:

```bash
php artisan schedule:list
php artisan queue:failed
```

`schedule:list` should report no scheduled tasks. Queue infrastructure is retained but unused.

## Verification

- Login and admin access
- Subreddit management
- JSON Import
- Reddit Posts dashboard and details
- Settings save/reveal behavior
- Manual DeepSeek analysis and saved report
