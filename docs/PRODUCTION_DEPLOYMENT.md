# Production and Shared-Hosting Deployment

## Production Environment

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example
APP_TIMEZONE=Asia/Dhaka
LOG_CHANNEL=stack
LOG_STACK=daily
LOG_DAILY_DAYS=30

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=reddit_ideas
DB_USERNAME=
DB_PASSWORD=

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=900

DEEPSEEK_API_KEY=
DEEPSEEK_BASE_URL=https://api.deepseek.com
DEEPSEEK_MODEL=deepseek-chat
DEEPSEEK_TIMEOUT=60
DEEPSEEK_RETRY_ATTEMPTS=2
```

Use HTTPS, a strong `APP_KEY`, a strong administrator password, and a least-privilege database user. Never commit `.env`.

## Deployment Order

```bash
php artisan down
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan up
```

Do not run `migrate:fresh` in production.

## Storage and Permissions

- Web server must serve the `public/` directory as document root.
- `storage/` and `bootstrap/cache/` must be writable by the PHP user.
- Keep `.env`, `storage/`, `vendor/`, and framework internals outside the public web root.

## Scheduler and Queue

The system cron invokes `schedule:run` every minute. Laravel rebuilds the event cron from the enabled
state and interval saved in **Admin → Settings → Reddit Comments Collection**:

```cron
* * * * * cd /path-to-app && php artisan schedule:run >> /dev/null 2>&1
```

The task is skipped when approved Reddit API credentials are not configured. The scheduler only
dispatches jobs; a queue worker is required for comment collection. Do not re-add Reddit listing/post
URL scraping tasks.

## Shared Hosting / cPanel

1. Select PHP 8.2+ and enable MySQL, mbstring, OpenSSL, cURL, XML, and tokenizer.
2. Upload the application outside `public_html` where possible.
3. Point the domain/subdomain document root to `public/`.
4. Create the MySQL database and user in cPanel.
5. Import/run migrations using Composer and Artisan via SSH or cPanel terminal.
6. Configure the Laravel scheduler cron and a queue worker for automated comment collection.
7. Set writable permissions for `storage/` and `bootstrap/cache/`.
8. For the included Mac development workaround, the database runs on port `3307`; production normally uses `3306`.

## Backups

- Daily database dumps, encrypted and retained off-server
- Regular `.env` backup in a secret manager
- Test restore procedures
- Backup before every migration/deployment

## Monitoring

Monitor:

- Application error log
- Failed jobs table (if background jobs are introduced)
- Scheduler execution for `reddit:collect-comments`
- Queue worker uptime and failed jobs
- Collection Logs for comment collection failures
- AI analysis failures and token usage
- Disk usage and database growth

## Security

- `APP_DEBUG=false`
- HTTPS-only
- Strong admin credentials
- API keys only in the encrypted AI provider table or server environment; never in frontend assets
- CSRF, authentication, and admin middleware enabled
- Keep dependencies patched with `composer update` in a controlled window
- Restrict access to admin tooling and logs at the web-server level where practical

## Post-Deploy Verification

```bash
php artisan migrate:status
php artisan schedule:list
php artisan test
```

Verify login, subreddit management, dashboard, post details, comment collection status, and a saved AI report.
