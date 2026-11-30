# Queue Setup

Automated Reddit comment collection is queue-driven:

```text
Scheduler → reddit:collect-comments → dispatch one job per eligible post
         → queue worker → RedditCommentCollector → comments + status
```

The scheduler command does not call Reddit. A queue worker is required for collection.

Use a persistent `queue:work` daemon under Supervisor/systemd when supported. On shared hosting without
persistent workers, use the cron-driven `queue:work --stop-when-empty` fallback. See
[Hosting and Deployment](HOSTING_DEPLOYMENT.md) for both approaches.

## Current `.env` values

```env
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=900
```

`DB_QUEUE_RETRY_AFTER` must remain higher than the job timeout
(`REDDIT_COMMENTS_JOB_TIMEOUT`, default `120`).

## Queue Worker

```bash
php artisan queue:work --tries=3 --timeout=120 --sleep=3
```

The job defines its own tries, exponential backoff, HTTP/job timeouts, uniqueness, overlap protection,
and rate limiting. Automatic dispatch uses `REDDIT_COMMENTS_BATCH_SIZE` as a controlled batch limit.

Duplicate prevention:

- Same post: `ShouldBeUnique` job lock + `WithoutOverlapping` + collector cache lock.
- Same comment: unique `reddit_comment_id` plus transactional upsert.
- Comments and completed/partial status are committed together in a database transaction.

Restart workers after deployment or environment changes:

```bash
php artisan queue:restart
```

## Shared Hosting Fallback

If a persistent worker is not possible, run a bounded worker from cron:

```cron
* * * * * cd /path-to-app && flock -n /tmp/reddit-queue.lock php artisan queue:work --stop-when-empty --tries=3 --timeout=120 --sleep=3 >> /dev/null 2>&1
```

## Failure Handling

- Temporary provider errors (HTTP 429, HTTP 5xx, connection failures) retry with exponential backoff.
- Request timeout: `REDDIT_COMMENTS_HTTP_TIMEOUT`; connect timeout: `REDDIT_COMMENTS_CONNECT_TIMEOUT`.
- Authentication, permission, and not-found errors fail without retry.
- Final job failures are stored in `failed_jobs` and logged with the post ID.
- Collection failures are also stored in Collection Logs and `comments_collection_error`.
