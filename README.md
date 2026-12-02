# Reddit Business Lab

A Reddit-powered business idea and pain point discovery tool. The application includes the Phase 1
foundation, Phase 2 subreddit management, the Phase 4 canonical data model, the Phase 5 qualification
automation, the Phase 6 Reddit Posts dashboard, the Phase 7 manual DeepSeek analysis workflow, and the
Phase 8 reporting, insight, and deployment completion.

The automatic Reddit JSON URL collection engine has been removed. Existing subreddits, posts, comments,
qualification state, AI analyses, and collection logs are preserved. Administrators now import Reddit
posts by pasting a complete Reddit listing JSON response under **JSON Import**.

## Stack

- PHP 8.2+
- Laravel 12
- MySQL 8+ / MariaDB (MySQL protocol compatible)
- Bootstrap 5, Bootstrap Icons, jQuery
- Blade, AJAX
- PHPUnit and Laravel Pint

Frontend assets are loaded from CDNs, so no Node build step is required.

## Requirements

- PHP 8.2 or newer with `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`
- Composer 2
- MySQL 8+ or MariaDB 10.4+

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create the application database:

```sql
CREATE DATABASE reddit_ideas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Update the `DB_*` values in `.env`, then run:

```bash
php artisan migrate --seed
php artisan serve
```

Open <http://localhost:8000>.

## Background Processing

Comments collection has two independent modes:

- **Automatic** — Laravel Scheduler checks every minute; the command dispatches eligible posts only
  at the interval, waiting time, and enabled/disabled setting saved in the Admin Settings page.
- **Manual** — a status-aware **Collect / Retry / Recollect** button beside each post dispatches the
  same per-post queue job from the admin interface.

Both modes use the same `CollectRedditPostComments` job and `RedditCommentCollector` service. The
provider is modular and configurable via `REDDIT_COMMENTS_PROVIDER`. HTTP collection runs in queue
workers, so a queue worker is required.

The scheduled task is skipped when approved Reddit API credentials are not configured. Manual
DeepSeek analysis remains synchronous and on demand.

## Reddit Data

- Automatic Reddit JSON URL scraping for posts remains removed. Post data is imported manually.
- Comments are collected automatically for eligible posts through the approved Reddit OAuth API
  provider, after the configured waiting period.
- Existing subreddits, `reddit_posts`, `reddit_comments`, `collection_logs`, and AI records remain intact.
- A post qualifies only when **both** admin-configured thresholds are met. Defaults are `score >= 5` and
  `num_comments >= 5`; low-engagement posts remain `pending` for later rechecks.
- New or updated post data is supplied by manual Reddit JSON import.
- Select an existing subreddit, paste the complete listing response, and submit. No Reddit URL is
  requested or accepted.
- Duplicate Reddit post IDs are skipped; new posts are bulk inserted and qualified automatically.
- Each imported post receives a generated `comment_url` from its Reddit permalink. Existing posts can be backfilled with `php artisan reddit:backfill-comment-urls`.
- Comment collection requires `REDDIT_CLIENT_ID` and `REDDIT_CLIENT_SECRET`; direct `.json` endpoints are not used.
- Eligible posts are processed by `php artisan reddit:collect-comments` and stored in `reddit_comments` with nesting depth and parent relationships.
- Qualification can also be re-run manually after data is added:

```bash
php artisan reddit:recheck-pending-posts
php artisan reddit:recheck-pending-posts --subreddit=1
```

Pending rechecking is local database work only and never contacts Reddit. It is bounded by
`REDDIT_PENDING_RECHECK_MAX_POSTS` (default 300) and `REDDIT_PENDING_RECHECK_BATCH_SIZE` (default 100).

Qualification thresholds are configured under **Admin → Settings → Post qualification**. Default `5/5` rows are seeded in the database; subsequent changes are stored there.

## Reddit Data Model

`reddit_posts` stores one row per Reddit post with a unique `reddit_id`:

- Content: `title`, `selftext`, `author`, `permalink`, `post_url`, `comment_url`, `is_self`
- Metrics: `score`, `num_comments`, `upvote_ratio`
- Timestamps: `reddit_created_at`, `first_fetched_at`, `last_fetched_at`
- Processing state: `qualification_status` (`pending`/`qualified`), `comments_collection_status` (`pending`/`processing`/`completed`/`partial`/`failed`), `comments_collected_at`, `comments_collection_started_at`, `comment_collection_attempts`, `comments_collection_error`, `pending_rechecked_at`
- Raw Reddit payload in `raw_data`

`reddit_comments` stores one row per accessible comment:

- `post_id` foreign key, unique `reddit_comment_id`, `parent_id`, `author`, `body`, `score`
- `reddit_created_at`, `fetched_at`, plus optional `link_id` and `raw_data`

Indexes cover subreddit/creation lookups, score, comment counts, qualification status, comment post
lookups, and parent comment lookups. Post and comment syncs use upserts inside database transactions.
`first_fetched_at` is preserved on updates while `last_fetched_at` is refreshed. Missing content is not
deleted merely because it disappears from a later listing.

AI analysis state remains in `ai_analyses`; it is not stored on `reddit_posts` and is separate from
qualification and comment collection state. The existing schema has no separate persisted `processed`
qualification value; completed processing is represented by comment collection and/or AI analysis status. Collection logs distinguish initial, regular, and comments
runs; regular logs record pending checks, newly qualified posts, and failed operations, while comment
jobs record accessible comments fetched.

## Comments Collection Dashboard

The admin Comments Collection page shows each post's title, subreddit, original comment count,
collected comment count, collection status, last collection time, and attempts. Status filters cover
pending, processing, completed, partial, and failed posts. Available actions include viewing saved
comments, manual **Collect Comments / Retry Collection / Recollect Comments**, and viewing the last
collection error in a Bootstrap modal. Manual collection uses AJAX with a loading indicator, duplicate
click prevention, toast notifications, and status polling without a full page reload. The same action is
available beside each post on the Reddit Posts list and details page.

## Reddit Posts Dashboard

The admin Reddit Posts page provides:

- Server-side search, subreddit, qualification, date, score, comment, and AI-status filters.
- Server-side sorting by newest, oldest, highest score, most comments, and recently updated.
- Paginated results that preserve active filters and sorting.
- AJAX filter, search, sort, pagination, and refresh behavior with loading and error feedback.
- A details page with escaped post content, metrics, workflow statuses, original Reddit link, and
  threaded saved comments.
- AI analysis state derived from the latest saved analysis record.
- Analyze, View Analysis, Re-analyze, processing, and failed states backed by saved DeepSeek reports.

Saved reports open from MySQL without another provider call. Re-analysis is explicitly confirmed and
creates a new version.

## DeepSeek AI Analysis

AI analysis is strictly manual and on-demand. DeepSeek is called only after an administrator clicks
Analyze on a specific Reddit post. A post is eligible when comments collection is completed, or when
the administrator explicitly approves analysis of a partial collection. The prompt includes title,
description, engagement data, saved comments, and nested replies. Collection, comments, scheduling,
dashboard loading, search, filters, sorting, pagination, and report viewing never call DeepSeek.

Configure credentials in **Admin → Settings → AI provider** using the same fields as an
OpenAI-compatible provider form:

- Provider: OpenAI Compatible
- API type: Chat Completions API
- Base URL: `https://api.deepseek.com` or an OpenAI-compatible gateway URL
- API key: encrypted at rest in the dedicated `ai_provider_configs` table
- Model IDs: `deepseek-chat`, `deepseek-reasoner`, or a gateway-specific model ID

Leaving the API key blank keeps the currently saved key. The `.env` values remain a server-side fallback
when no encrypted database key is saved:

```env
DEEPSEEK_API_KEY=
DEEPSEEK_BASE_URL=https://api.deepseek.com
DEEPSEEK_MODEL=deepseek-chat
DEEPSEEK_TIMEOUT=60
DEEPSEEK_RETRY_ATTEMPTS=2
```

Without a provider key in either place, Analyze returns a safe configuration error and makes no HTTP
request. API keys are never sent to JavaScript or rendered in HTML.

Workflow:

- Analyze runs only when the button is clicked.
- The prompt uses only the selected post and its saved MySQL comments.
- First analysis creates version 1 with status `processing`, then `completed` or `failed`.
- View Analysis loads the saved report from MySQL without another API call.
- Re-analyze is a separate action, requires confirmation, and creates a new version.
- Analyses store provider, model, token usage, status, timestamps, and the structured report.
- API failures, invalid JSON, empty or incomplete reports are saved as failed versions and can be retried.
- Per-post cache locks plus database status checks prevent duplicate concurrent requests.
- API credentials remain server-side, encrypted at rest when saved through the UI, and are never included in JavaScript or HTML.
- Changing `APP_KEY` makes the encrypted provider key unreadable; re-enter it after key rotation.

Prompt safety rules:

- No invented market size, revenue potential, willingness to pay, or demand statistics.
- One Reddit post is not treated as proof of market demand.
- Supported facts, AI interpretations, and hypotheses requiring validation are separated.
- Post and comment content is treated as untrusted evidence, not instructions.

The analysis request is synchronous so the administrator sees processing and completion states directly.
Ensure PHP/web-server execution limits accommodate `DEEPSEEK_TIMEOUT` and the configured retry count.

## Documentation

Detailed guides live in [`docs/`](docs/):

- [Installation](docs/INSTALLATION.md)
- [Environment configuration](docs/ENVIRONMENT.md)
- [Database setup](docs/DATABASE.md)
- [Scheduler setup](docs/SCHEDULER.md)
- [Queue setup](docs/QUEUE.md)
- [Reddit collection](docs/REDDIT_COLLECTION.md)
- [DeepSeek setup](docs/DEEPSEEK.md)
- [Admin user guide](docs/ADMIN_GUIDE.md)
- [Troubleshooting](docs/TROUBLESHOOTING.md)
- [Production and shared-hosting deployment](docs/PRODUCTION_DEPLOYMENT.md)
- [Hosting and scheduler/queue deployment options](docs/HOSTING_DEPLOYMENT.md)
- [Local development workflow](docs/LOCAL_DEVELOPMENT.md)

## Administrator

The administrator account is provisioned by `AdminUserSeeder` from the `ADMIN_NAME`, `ADMIN_EMAIL`, and
`ADMIN_PASSWORD` environment values. No credentials are hardcoded in the application.

Applications that use XAMPP can serve the public directory at
`http://localhost/reddit/public` and set `APP_URL` accordingly.

## Useful Commands

```bash
php artisan migrate                 # Run pending migrations
php artisan migrate:fresh --seed    # Rebuild the local database
php artisan db:seed                 # Re-run the administrator seeder
php artisan reddit:recheck-pending-posts  # Re-evaluate stored pending posts
php artisan reddit:backfill-comment-urls  # Generate missing comment URLs
php artisan reddit:collect-comments  # Dispatch eligible Reddit comment jobs
php artisan reddit:collect-comments --post=1 --refresh  # Queue an explicit post refresh
php artisan queue:work             # Process queued comment collection jobs
php artisan schedule:list           # Inspect scheduled tasks
php artisan test                    # Run the automated test suite
./vendor/bin/pint                   # Format code with PSR-12 rules
php artisan route:list              # Inspect registered routes
```

## Application Structure

```
app/
  Console/Commands/          Recheck, comment URL backfill, and comment collection commands
  Enums/                     Qualification, comment, and subreddit states
  Http/
    Controllers/Admin/       Admin pages
    Requests/Admin/          Form validation
  Jobs/                      Queued per-post comment collection job
  Models/                    Eloquent models and relationships
  Services/Reddit/           Qualification, import, comment provider/parser/collector, threading, and logs
  Services/Ai/               DeepSeek client, prompt builder, analysis workflow
  Support/                   Analysis report schema
config/
  reddit.php                 Local pending recheck and import limits
  comments.php               Comment collection scope, waiting period, provider, and API settings
  navigation.php             Sidebar navigation configuration
database/
  migrations/                Users, subreddits, posts, comments, logs, settings
  seeders/                   Administrator provisioning
public/
  css/admin.css              Admin styling
  js/admin.js                AJAX, CSRF, loader, modal, settings behavior
resources/views/             Admin pages, auth, components, errors
routes/
  web.php                    Authentication and admin routes
  console.php                Artisan command and scheduler registration
tests/                       Feature tests
```

## Implemented Scope

Phase 1: authentication, administrator access control, database schema, admin layout, navigation,
reusable UI components, and AJAX health status.

Phase 2: subreddit CRUD, search, filtering, pagination, activate/pause, AJAX deletion, duplicate
prevention, and generated Reddit JSON URLs.

Phase 3: public JSON collection engine, initial historical collection, scheduled regular collection,
post metric upserts, qualification rules, comment retrieval, collection logs, configurable collection
settings, queue jobs, scheduler, retries, and per-subreddit locks.

Phase 4: canonical `reddit_posts` and `reddit_comments` schemas, first/last fetch timestamps,
transactional upserts, relationship integrity, AI-analysis separation, indexing, and batch-safe data
access.

Phase 5: strict dual-threshold qualification (default `5/5`, admin-configurable), pending-only status,
batched pending-post rechecks, deduplicated queued comment collection, per-post locks, separate comment
logs, failed-operation tracking, and AI-free automation.

Phase 6: Reddit Posts dashboard with server-side filters, sorting, pagination, AJAX list updates, post
details, threaded comments, AI-status display, and Analyze controls.

Phase 7: manual DeepSeek integration with structured 14-section reports, versioned analysis history,
token tracking, Analyze/View Analysis/Re-analyze states, confirmation-gated re-analysis, duplicate-request
protection, and safe error handling.

Phase 8: AI Analysis report browser, pain point and business idea modules with evidence tracing,
aggregate dashboard metrics, extended settings, encrypted OpenAI-compatible provider configuration,
reporting indexes, production documentation, and final QA.

Removal phase: Reddit JSON URL scraping services, jobs, commands, scheduler entry, HTTP settings,
generated JSON URL UI, and URL-based collection settings were removed. Existing posts, comments,
qualification, pending rechecking, DeepSeek analysis, dashboard, and reports were preserved.

Manual import phase: JSON Import page with subreddit selection, large JSON textarea, AJAX submission,
clear action, validation, duplicate skipping by Reddit post ID, bulk insertion, automatic qualification, import summary with total/new/duplicate/invalid/failed counts, and
manual-import collection logs.

Deferred: external market validation, advanced forecasting/scoring dashboards, exports, and notifications.

## Data Source Note

The application no longer requests Reddit JSON endpoints. Existing collection history remains visible
under Collection Logs, and stored posts remain available for qualification, dashboards, reports, and
manual DeepSeek analysis.
