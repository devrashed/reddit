# Local Development

## Setup

```bash
composer install
php artisan migrate
php artisan config:clear
php artisan serve
```

Use the local MySQL database configured in `.env`.

## Manual JSON import

1. Log in as admin.
2. Open **JSON Import**.
3. Select a subreddit.
4. Paste a complete Reddit listing JSON.
5. Submit and review the import summary.

## Qualification

Thresholds are configured under **Admin → Settings → Post qualification**.

Pending recheck:

```bash
php artisan reddit:recheck-pending-posts
```

## AI analysis

AI analysis is manual. Open a Reddit post and click **Analyze** / **Retry analysis** / **Re-analyze**.
Configure the provider under **Admin → Settings → AI provider**.

## Tests

Tests use in-memory SQLite and refuse to run against the development MySQL database.

```bash
php artisan config:clear
php artisan test
```

## Comment collection

Comment collection has been removed. Existing legacy comment records are preserved but are not used by
the current UI, import, qualification, or AI workflows.
