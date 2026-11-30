# Troubleshooting

## Database Connection Refused

Start MySQL/MariaDB and verify the host, port, database, and credentials in `.env`.

```bash
php artisan migrate:status
```

On this Mac development setup, the isolated MariaDB service uses port `3307`.

## 500 Error After Database Outage

Clear stale sessions if needed and verify the database is reachable. The application requires database-backed sessions.

## Comments Are Not Being Collected

Verify:

```bash
php artisan schedule:list
php artisan reddit:collect-comments
```

Check:

- `REDDIT_CLIENT_ID` / `REDDIT_CLIENT_SECRET` are configured
- Post has a non-empty `comment_url`
- `comments_collection_status` is `pending`, `failed`, or `partial`
- Attempts are below `REDDIT_COMMENTS_MAX_ATTEMPTS`
- Waiting period has elapsed
- Selected scope (`all` or `qualified`) matches the post
- Inspect `comments_collection_error` on the post for the last failure

Completed posts are skipped automatically. To collect one again:

```bash
php artisan reddit:collect-comments --post=123 --refresh
```

## Queue Worker Not Running

The scheduler only dispatches jobs. Start a worker:

```bash
php artisan queue:work --tries=3 --timeout=120 --sleep=3
```

Check `failed_jobs` and restart workers after deployment:

```bash
php artisan queue:failed
php artisan queue:restart
```

## Reddit OAuth Errors

HTTP 401/403 usually means the approved Reddit API credentials or app permissions are invalid. HTTP 429
means the provider rate limit was reached; reduce batch size or increase the wait period. The collector
marks failed posts for retry until the attempt cap is reached.

## No New Reddit Data

Automatic Reddit JSON URL collection has been removed. New posts will not appear until manual Reddit
JSON import is implemented. Existing posts remain available in the database and dashboard.

## Pending Posts Are Not Qualifying

Qualification requires both configured thresholds (default `score >= 5`, `num_comments >= 5`). Change them under **Admin → Settings → Post qualification**. Stored pending posts can be rechecked
locally:

```bash
php artisan reddit:recheck-pending-posts
```

No HTTP request is made.

## Jobs Queued but Not Processed

The current Reddit and AI workflows do not require background jobs. If a future feature adds jobs, start
a queue worker and configure the cron fallback from the Queue guide.

## AI Button Shows Configuration Error

Set `DEEPSEEK_API_KEY` in `.env` and run `php artisan config:clear`.

## AI Request Fails

Check Collection/AI errors for:

- Invalid credentials (401)
- Insufficient credits (402)
- Rate limits (429)
- Timeout or provider outage
- Invalid or incomplete model JSON

Failed versions can be retried intentionally.

## Analysis Stuck in Processing

Wait for timeout/stale recovery, then retry. Locks and duplicate protection prevent concurrent calls.

## No Pain Point or Idea Appears

Insights are created only for successfully completed analyses. Failed or incomplete reports do not create insight records.

## Permission Errors

Ensure `storage/` and `bootstrap/cache/` are writable by the web/PHP user.

## Assets Unavailable

Bootstrap, Bootstrap Icons, and jQuery are CDN-hosted. Verify internet access or vendor them locally.

## Debugging

Set `APP_DEBUG=true` only locally. Never expose debug pages or credentials in production.
