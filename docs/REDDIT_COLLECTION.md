# Reddit Data Guide

## Current Data Source

Automatic subreddit listing JSON scraping remains removed. Posts are imported manually.

Comments are collected automatically for eligible posts through a modular provider. The default provider
uses Reddit's approved OAuth API; direct `.json` endpoints are not used. Existing `subreddits`,
`reddit_posts`, `reddit_comments`, and `collection_logs` records are preserved.

## Status Model

The existing application keeps post workflow states separate:

- `qualification_status`: `pending`, `qualified`
- `comments_collection_status`: `pending`, `processing`, `completed`, `partial`, `failed`
- `ai_analyses.analysis_status`: `not_analyzed`, `pending`, `processing`, `completed`, `failed`

There is no separate persisted `processed` qualification value in the existing schema. Completed
processing is represented by the comment collection and/or AI analysis status, while the post's
qualification status remains `pending` or `qualified`.

## Qualification

A stored post qualifies only when **both** configured conditions are true:

- score >= configured minimum upvotes
- `num_comments` >= configured minimum comments

Default `5/5` rows are seeded in the database. Administrators can change both values under **Admin →
Settings → Post qualification**. Values must be non-negative integers.

Posts below either threshold remain stored as `pending`. Qualification is applied to stored data and
does not call Reddit.

## Pending Rechecking

Pending posts can be re-evaluated locally against their current stored metrics:

```bash
php artisan reddit:recheck-pending-posts
php artisan reddit:recheck-pending-posts --subreddit=1
```

The recheck marks checked posts with `pending_rechecked_at`. It never makes an HTTP request. Limits are
configured in `config/reddit.php`.

## Automated Comment Collection

Laravel Scheduler checks every minute. `reddit:collect-comments --scheduled` dispatches individual
queued jobs only when automatic collection is enabled and the configured dispatch interval has elapsed.
The enabled state, interval, and post-import waiting time are database-backed Admin Settings. A queue
worker performs the HTTP collection.

Both automatic and manual modes dispatch the same `CollectRedditPostComments` job. The job resolves the
post ID, reads/validates `comment_url`, and calls the shared `RedditCommentCollector` service. The
provider is modular and configurable through `REDDIT_COMMENTS_PROVIDER`; it must implement
`App\Contracts\RedditCommentProvider`. The default OAuth provider uses the post Reddit ID and does not
assume that appending `.json` grants access.

Administrators can also trigger collection manually with the **Collect Comments / Retry Collection /
Recollect Comments** button beside a post on Reddit Posts, post details, or the Comments Collection page.
Manual actions dispatch the same `CollectRedditPostComments` job and use the same
`RedditCommentCollector` service, bypass the automatic waiting period, and show loading, toast, and
polled status updates through AJAX without a full page reload.

Eligibility:

- Post has a non-empty `comment_url`.
- `comments_collection_status` is `pending`, `failed`, or `partial`.
- Attempts are below `REDDIT_COMMENTS_MAX_ATTEMPTS`.
- The configured waiting period has elapsed.
- Scope is `all` imported posts or `qualified` posts, controlled by `REDDIT_COMMENTS_SCOPE`.

Collection flow:

```text
Scheduler → eligible IDs → queued per-post job → OAuth provider
→ two-listing Reddit response → recursive comment parser
→ reddit_comments upsert → post comment status update → collection log
```

Jobs use unique/overlap locks, per-minute rate limiting, HTTP timeout, retry attempts, controlled batch
dispatch, and exponential backoff. HTTP 429, HTTP 5xx, and connection failures are retryable;
authentication and not-found errors are not. Comments are upserted by unique `reddit_comment_id`, and
the comment save plus completed/partial status update run in one database transaction.

Comments are stored as individual rows with `parent_id` and `depth`; `more` placeholders are never stored
as comments. When unexpanded `more` placeholders remain, the post status becomes `partial`; otherwise it
becomes `completed`. `comments_collection_started_at` records the latest attempt start, `comments_collected_at`
records successful completion, and `comment_collection_attempts` records attempts. A provider/collection
failure sets `failed` and stores the message in `comments_collection_error`. Failed and partial posts
retry until `REDDIT_COMMENTS_MAX_ATTEMPTS`; existing collected comments are preserved through upsert.
Completed is set only after comments have been saved successfully.

The **Comments Collection** admin page exposes status filters and actions for viewing comments,
retrying failed/partial posts, recollecting completed posts, and reading collection errors.

Completed posts are not processed again automatically. Explicit refresh:

```bash
php artisan reddit:collect-comments --post=123 --refresh
```

Existing comments remain rendered as a threaded tree on post details pages. Comment collection does not
trigger DeepSeek analysis.

## Manual Import

Administrators import posts from **Admin → JSON Import**:

1. Select an existing subreddit.
2. Paste a complete Reddit listing JSON response containing `data.children`.
3. Click **Import JSON**.

The import:

- Accepts pasted JSON only; no Reddit URL is requested.
- Validates JSON syntax and listing structure.
- Imports valid `t3` post entries and ignores other item types.
- Checks duplicate Reddit post IDs, skips existing posts, and continues with new posts.
- Generates and stores a `comment_url` from the post permalink for each new post.
- Runs qualification automatically using the configured score and comment thresholds.
- Returns a summary of total posts found, new posts imported, duplicate posts skipped, invalid posts skipped, and failed records (if any).
- Records each run under Collection Logs with type `import`.
- Does not import comments.

The **Clear** button resets the textarea and hides the previous result. Import submission uses jQuery AJAX.

Existing posts missing `comment_url` can be backfilled safely:

```bash
php artisan reddit:backfill-comment-urls
```

The backfill only fills null/empty `comment_url` values and does not overwrite existing values.

## Import Limits

- Server-side JSON character limit: `REDDIT_IMPORT_MAX_CHARACTERS` (default `8,000,000`).
- Import request byte cap: `REDDIT_IMPORT_REQUEST_MAX_BYTES` (default `16,000,000`).
- PHP `post_max_size` and the web server body limit are also respected.
- Oversized requests return HTTP 413 with a clear size-limit message.
- New posts are inserted in 200-row chunks inside a database transaction.
- The submitted JSON is not flashed back into the session and is not written to logs.

## JSON Field Mapping

`RedditJsonParser` uses `json_decode()` and reads `data.children[].data`. It maps values to the existing
`reddit_posts` schema; no duplicate columns are introduced.

| Reddit JSON field | Existing database column |
|---|---|
| `id` | `reddit_id` |
| `title` | `title` |
| `selftext` | `selftext` |
| `author` | `author` |
| `score` | `score` |
| `num_comments` | `num_comments` |
| `created_utc` | `reddit_created_at` |
| `permalink` | `permalink` |
| `url` | `post_url` |
| derived from `permalink`/Reddit URL | `comment_url` |
| `is_self` | `is_self` |
| `upvote_ratio` | `upvote_ratio` |
| full post data object | `raw_data` |

The selected subreddit supplies `subreddit_id`. `first_fetched_at` and `last_fetched_at` are set at import
time. Items without a valid `id`, `title`, and `created_utc` are ignored and counted in the import summary.
