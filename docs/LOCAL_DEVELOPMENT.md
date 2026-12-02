# Local Development Workflow

## 1. Local environment

This project currently runs locally with:

```env
DB_CONNECTION=mysql
DB_PORT=3306
DB_DATABASE=reddit_ideas
QUEUE_CONNECTION=database
CACHE_STORE=database
DB_QUEUE_RETRY_AFTER=900
```

Install/migrate:

```bash
composer install
php artisan migrate
php artisan config:clear
```

Keep these tables present:

```text
cache
jobs
failed_jobs
```

## 2. Local-only fixture provider

To test the complete queue/status workflow without Reddit credentials, set:

```env
REDDIT_COMMENTS_PROVIDER=App\Services\Reddit\LocalFixtureCommentProvider
```

Then:

```bash
php artisan config:clear
```

This provider:

- Works only in `local` and `testing` environments.
- Makes **no Reddit HTTP request**.
- Returns deterministic fixture comments and one nested reply.
- Is not a production data source.

For real Reddit data, switch back to:

```env
REDDIT_COMMENTS_PROVIDER=App\Services\Reddit\RedditOAuthCommentProvider
REDDIT_CLIENT_ID=your-approved-client-id
REDDIT_CLIENT_SECRET=your-approved-client-secret
REDDIT_USER_AGENT="RedditBusinessLab/1.0"
```

Do not assume `.json` access is available. The OAuth provider is the approved access path.

## 3. Verified local workflow

The following was executed locally against the real MySQL database using the local fixture provider:

- Manual AJAX Collect Comments → queued job → local `queue:work` → status `completed`
- 2 fixture comments saved, including one nested reply at depth 1
- Manual collection worked without running `schedule:work`
- Automatic collection with `schedule:work` + local `queue:work` → status `completed`
- Temporary QA posts/comments/logs were removed after verification
- Existing 5 posts, 9 historical logs, and admin user were preserved

Test database safety:

- `tests/TestCase.php` refuses to run if the active DB connection is not SQLite.
- Run `php artisan config:clear` before `php artisan test`.
- Tests use in-memory SQLite from `phpunit.xml`, never the development MySQL database.

## 4. Start the queue worker

Open a terminal and keep it running:

```bash
php artisan queue:work --tries=3 --timeout=120 --sleep=3
```

For development with automatic code reload:

```bash
php artisan queue:listen --tries=3 --timeout=120
```

The queue worker is required for both manual and automatic collection.

## 5. Test Manual Collection without Scheduler

You do **not** need `schedule:work` for this test.

1. Start the queue worker.
2. Log in as admin.
3. Open **Reddit Posts** or **Comments Collection**.
4. Ensure the post has `comment_url` and comments status `pending`.
5. Click **Collect Comments**.
6. The AJAX request queues `CollectRedditPostComments`.
7. The running queue worker processes it.
8. The dashboard polls status and updates the badge/button.
9. Confirm comments in `reddit_comments` and status `completed`.

With the fixture provider, verify expected comments:

```bash
php artisan reddit:test-comment-provider --post=POST_ID --fetch
```

Expected: 2 parsed comments, 1 nested reply, no database writes.

## 6. Test Automatic Collection with Scheduler

Use two terminals:

Terminal 1:

```bash
php artisan queue:work --tries=3 --timeout=120 --sleep=3
```

Terminal 2:

```bash
php artisan schedule:work
```

Set local Admin settings for fast testing:

- Automatic collection: **Enabled**
- Scheduler check interval: **Every 1 minute**
- Waiting time: **Immediately**

Then:

1. Create/import a pending post with `comment_url`.
2. Wait for the next schedule run.
3. Confirm `CollectRedditPostComments` was queued.
4. Confirm the queue worker saved comments and updated status.
5. Check **Comments Collection** dashboard.

Verify scheduler:

```bash
php artisan schedule:list
```

## 7. Provider access verification

Before switching to a real provider:

```bash
php artisan reddit:test-comment-provider --post=POST_ID --fetch
```

This command:

- Shows the configured provider class and name.
- Checks `isConfigured()`.
- Fetches and parses comments only when `--fetch` is passed.
- Does **not** save comments or change status.
- Does **not** call DeepSeek.

If the real provider test fails, do not enable automatic collection until provider access is working.

## 8. Useful checks

```bash
php artisan queue:failed
php artisan schedule:list
php artisan reddit:test-comment-provider --post=POST_ID
```

Check logs:

```text
storage/logs/laravel.log
```

## 9. cPanel deployment

Do not use the local fixture provider in production.

For cPanel, follow:

- `docs/HOSTING_DEPLOYMENT.md`
- Scheduler trigger: `php artisan schedule:run` every minute via cPanel cron
- Queue fallback: `php artisan queue:work --stop-when-empty --tries=3 --timeout=120 --sleep=3` with `flock`
- Or a Supervisor-managed `queue:work` if supported

Production must use approved Reddit credentials and a configured approved provider.


## TLS / CA bundle troubleshooting (local XAMPP)

If the AI provider or Reddit provider fails with:

```text
cURL error 77: error adding trust anchors from file
```

set a valid CA bundle in `.env`:

```env
APP_CA_BUNDLE=/Applications/XAMPP/xamppfiles/share/curl/curl-ca-bundle.crt
```

Then:

```bash
php artisan optimize:clear
```

Restart `php artisan serve`, `queue:work`, and `schedule:work`. The application also falls back to
PHP `openssl.cafile` when `APP_CA_BUNDLE` is blank.
