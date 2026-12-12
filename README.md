# Unique Biz Idea

A community-powered business idea and pain point discovery tool. The application includes the Phase 1
foundation, Phase 2 subreddit management, the Phase 4 canonical data model, the Phase 5 qualification
automation, the Phase 6 Community Posts dashboard, the Phase 7 manual DeepSeek analysis workflow, and the
Phase 8 reporting, insight, and deployment completion.

The automatic JSON URL collection engine has been removed. Comment collection has also been
removed. Existing subreddits, posts, legacy comment records, qualification state, AI analyses, and
historical collection logs are preserved. Administrators import community posts by pasting a complete
community listing JSON response under **JSON Import**.

## Public Homepage

The public landing page is available at `/` and includes navigation, hero, value proposition,
feature cards, a three-step workflow, pricing packages, FAQ, and footer links. Pricing is driven by the
`subscription_packages` database table; subscription activation is manual and no payment gateway is
connected.

## Subscription Packages

Packages live in `subscription_packages` and are seeded by `SubscriptionPackageSeeder`. The public
homepage and account status page load active packages in `sort_order`.

- **Starter** — $29 monthly, 30-day duration. Expiry is calculated consistently as
  `starts_at + 30 days`.
- **Lifetime** — $99 one-time, no duration and no expiry.

Add packages by inserting rows or deactivating them with `is_active = false`; no pricing values are
hardcoded in the application.

## Subscription Workflow

Subscription activation is manual and does not use a payment gateway:

1. A signed-in member selects Starter or Lifetime on `/account`; a `pending` request is created.
2. Nothing is marked paid when a package is selected.
3. An administrator reviews the record under **Admin → Subscription Management → Subscriptions**.
   Approval requires an explicit confirmation that payment or access approval was verified outside the
   application.
4. The admin sets the activation date. Activation stores `starts_at`, calculates `expires_at` as
   30 days later for Starter, stores no expiry for Lifetime, and records `activated_at` and
   `activated_by`.
5. Active members can open `/workspace`. Pending, expired, cancelled, and rejected requests do not receive
   workspace access.

**Admin → Subscription Management → Users** lists every registered account, its latest package and
subscription state, with search and account-role filters. The Subscriptions page filters records by
status and links back to the matching user account.

Administrators can activate or deactivate a member account from the Users page. The member receives an
email notification about the status change. Deactivated members cannot sign in and existing sessions are
ended on the next request; reactivating the account restores login access. Administrator accounts are
protected from deactivation.

Statuses are `pending`, `active`, `expired`, `cancelled`, and `rejected`. A member can have only one
pending or active subscription at a time. Admins can renew a monthly subscription; renewal extends an
active period from its current expiry or starts a new 30-day period from today when expired. Overdue
subscriptions are expired lazily and by the hourly scheduled `subscriptions:expire-overdue` command.

## User Dashboard and Access Control

After login, members are redirected to `/dashboard`. Member pages keep the public header and footer and add
a left member navigation: **Dashboard**, **My Account**, and **Billing**.

The dashboard shows the welcome message and a clean feed of qualified product opportunities; the left
sidebar shows the current package, status, and remaining days. Clicking an opportunity headline opens its
detail page with the community discussion and any available AI opportunity insight. Starter and Lifetime
subscribers receive the same dashboard feed and member UI. `/billing` shows the current plan, activation and
expiration dates, manual activation instructions, and subscription history; `/account` keeps the profile,
plan features, and plan-selection flow.

- **Pending** shows: “Your subscription request is awaiting Admin approval.”
- **Expired** shows: “Your subscription has expired. Please contact the administrator to renew your access.”
- **Active** grants access to the opportunity feed, opportunity details, and `/workspace`.

Access decisions are centralized in `SubscriptionAccessService` and enforced by the `subscription.active`
middleware. Controllers and views consume the same access snapshot instead of re-checking subscription
status independently. Each screen reads only the authenticated user's records; no user-id route parameter
is accepted. Administrator routes and permissions are unchanged.

Payment gateway integration is intentionally deferred. See `docs/PAYMENT_INTEGRATION.md` for the planned
extension path; activation and expiry remain reusable service methods so a provider can be added later
without changing package, dashboard, or access-control code.

## Subscription Architecture

- `SubscriptionPackage` owns database-driven package, price, billing, duration, and feature data.
- `Subscription` belongs to a user, a package, and an activating administrator; `User` exposes
  `subscriptions()` and `latestSubscription()` relationships.
- `SubscriptionService` owns the reusable lifecycle: request, activate, reject, cancel, renew, and expire.
- `SubscriptionPackage::expiresAtFrom()` is the only expiry calculation.
- `SubscriptionAccessService` is the only member access decision; `subscription.active` middleware enforces
  it for protected features.
- `subscriptions` has foreign keys to users and packages, plus indexes for user/status and status/expiry
  filtering. Package slugs are unique and active packages are ordered by `sort_order`.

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

No collection scheduler or queue job is registered. AI analysis is manual and synchronous.
Queue infrastructure remains available but is not required for current post import, qualification,
dashboard, or AI analysis workflows.

The subscription expiration check is scheduled hourly:

```bash
php artisan schedule:work   # local
php artisan schedule:list   # verify the registered check
```

## Community Data

- Automatic JSON URL scraping for posts remains removed. Post data is imported manually.
- Existing subreddits, `reddit_posts`, legacy `reddit_comments`, `collection_logs`, and AI records remain intact.
- A post qualifies only when **both** admin-configured thresholds are met. Defaults are `score >= 5` and
  `num_comments >= 5`; low-engagement posts remain `pending` for later rechecks.
- New or updated post data is supplied by manual community JSON import.
- Select an existing subreddit, paste the complete listing response, and submit. No source URL is
  requested or accepted.
- Duplicate post IDs are skipped; new posts are bulk inserted and qualified automatically.
- Qualification can also be re-run manually after data is added:

```bash
php artisan reddit:recheck-pending-posts
php artisan reddit:recheck-pending-posts --subreddit=1
```

Pending rechecking is local database work only and never contacts the source platform. It is bounded by
`REDDIT_PENDING_RECHECK_MAX_POSTS` (default 300) and `REDDIT_PENDING_RECHECK_BATCH_SIZE` (default 100).

Qualification thresholds are configured under **Admin → Settings → Post qualification**. Default `5/5` rows are seeded in the database; subsequent changes are stored there.

## Community Data Model

`reddit_posts` stores one row per community post with a unique `reddit_id`:

- Content: `title`, `selftext`, `author`, `permalink`, `post_url`, `is_self`
- Metrics: `score`, `num_comments`, `upvote_ratio`
- Timestamps: `reddit_created_at`, `first_fetched_at`, `last_fetched_at`
- Processing state: `qualification_status` (`pending`/`qualified`), `qualified_at`, `pending_rechecked_at`
- Raw source payload in `raw_data`

Legacy `reddit_comments` records remain in the database for historical compatibility but are not read or written by the current application.

AI analysis state remains in `ai_analyses`; it is not stored on `reddit_posts` and is separate from
qualification state. The existing schema has no separate persisted `processed` qualification value.
Collection logs retain historical initial, regular, and import runs.

## Community Posts Dashboard

The admin Community Posts page provides:

- Server-side search, subreddit, qualification, date, score, comment, and AI-status filters.
- Server-side sorting by newest, oldest, highest score, most comments, and recently updated.
- Paginated results that preserve active filters and sorting.
- AJAX filter, search, sort, pagination, and refresh behavior with loading and error feedback.
- A details page with escaped post content, metrics, qualification status, original source link, and
  AI analysis state.
- AI analysis state derived from the latest saved analysis record.
- Analyze, View Analysis, Re-analyze, processing, and failed states backed by saved DeepSeek reports.

Saved reports open from MySQL without another provider call. Re-analysis is explicitly confirmed and
creates a new version.

## DeepSeek AI Analysis

AI analysis is strictly manual and on-demand. DeepSeek is called only after an administrator clicks
Analyze on a specific community post. The prompt uses post title, description, and engagement data.
Dashboard loading, search, filters, sorting, pagination, and report viewing never call DeepSeek.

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
- The prompt uses only the selected community post data.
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
- One community post is not treated as proof of market demand.
- Supported facts, AI interpretations, and hypotheses requiring validation are separated.
- Post content is treated as untrusted evidence, not instructions.

The analysis request is synchronous so the administrator sees processing and completion states directly.
Ensure PHP/web-server execution limits accommodate `DEEPSEEK_TIMEOUT` and the configured retry count.

## Documentation

Detailed guides live in [`docs/`](docs/):

- [Installation](docs/INSTALLATION.md)
- [Environment configuration](docs/ENVIRONMENT.md)
- [Database setup](docs/DATABASE.md)
- [DeepSeek setup](docs/DEEPSEEK.md)
- [Admin user guide](docs/ADMIN_GUIDE.md)
- [Troubleshooting](docs/TROUBLESHOOTING.md)
- [Production and shared-hosting deployment](docs/PRODUCTION_DEPLOYMENT.md)

## Registration and Authentication

- `/register` is the public member access page with horizontal **Sign Up** and **Login** tabs.
- The public navigation Login and Get Started links both open member access. Sign Up creates a member
  account; the Login tab authenticates an existing member.
- The `users.usertype` value is the authoritative role source. Accounts with `usertype = Administrator`
  use `/login` and the admin dashboard; all other accounts use the member Login tab.
- `/login` is reserved for administrator sign-in. Member credentials submitted there are rejected and
  redirected to the member Login tab. Administrator accounts submitted through the member tab are rejected
  and redirected to `/login`.
- The legacy `users.is_admin` column is retained for compatibility but is not used for authorization.
- Email addresses are normalized and must be unique; passwords are hashed with Laravel's hasher.
- With email verification enabled (default), new members are sent to the member login page with a message
  to verify their email before signing in. After verification they can sign in and reach `/account`, which
  shows account status and available subscription plans.
- Login redirects administrators to the admin dashboard and members to `/dashboard`.
- Members can change their password from **My Account → Change Password** or the member sidebar.
- Members can update their name and email at **Profile** (`/account/profile`). A new email is stored in `users.pending_email` and the old email stays the sign-in address until the member opens the link sent to the new address (signed-in, single-use, 60 minutes; only a SHA-256 hash of the token is stored). Verification is required even when `AUTH_EMAIL_VERIFICATION=false`. The old address is notified when the change completes.
- Password reset is available at `/forgot-password` using Laravel's password broker.
- Email verification is configurable with `AUTH_EMAIL_VERIFICATION` (default `true`). When enabled,
  registration sends a verification link without signing the member in; unverified members cannot sign in
  and are shown a resend action on the member login page. The link can be opened while signed out and
  redirects to login after verification. Member features additionally require a verified email; the profile,
  email-change, resend and logout routes stay reachable for already-authenticated accounts. Administrators
  are unaffected. The profile page always shows verification status with a resend button.
- CSRF protection, login throttling, registration throttling, and password-reset throttling are enabled.
- Admin routes require authentication and administrator access, plus a verified email when email
  verification is enabled.
- Administrators can change their password from the top-right account menu. The `users` table includes a
  `usertype` column; existing admins are labeled `Administrator`.

## Administrator

The administrator account is provisioned by `AdminUserSeeder` from the `ADMIN_NAME`, `ADMIN_EMAIL`, and
`ADMIN_PASSWORD` environment values. No credentials are hardcoded in the application.

Applications that use XAMPP can serve the public directory at
`http://localhost/reddit/public` and set `APP_URL` accordingly.

## Useful Commands

```bash
php artisan migrate                 # Run pending migrations
php artisan migrate:fresh --seed    # Rebuild the local database
php artisan db:seed                 # Re-run the administrator and package seeders
php artisan db:seed --class=SubscriptionPackageSeeder  # Seed default packages
php artisan subscriptions:expire-overdue  # Mark overdue subscriptions expired
php artisan reddit:recheck-pending-posts  # Re-evaluate stored pending posts
php artisan test                    # Run the automated test suite
./vendor/bin/pint                   # Format code with PSR-12 rules
php artisan route:list              # Inspect registered routes
```

## Testing

The feature suite covers the public homepage and responsive markers, navigation and CTAs, pricing,
registration and duplicate-email prevention, login/logout, password validation, protected-route
redirects, Starter and Lifetime selection, pending requests, admin activation, activation-date and expiry
calculation, rejection, cancellation, expiration, access restrictions, package-price tampering, user data
isolation, admin-only actions, CSRF tokens, validation, community import/qualification, and existing admin
pages.

```bash
php artisan test
./vendor/bin/pint --test
```

## Application Structure

```
app/
  Console/Commands/          Pending post recheck command
  Enums/                     Qualification, AI, and subreddit states
  Http/
    Controllers/Admin/       Admin pages
    Requests/Admin/          Form validation
  Models/                    Eloquent models and relationships
  Services/Reddit/           Qualification, import, upsert, and log services
  Services/Ai/               DeepSeek client, prompt builder, analysis workflow
  Support/                   Analysis report schema
config/
  reddit.php                 Local pending recheck and import limits
  navigation.php             Sidebar navigation configuration
database/
  migrations/                Users, subreddits, posts, logs, settings
  seeders/                   Administrator provisioning
public/
  css/admin.css              Admin styling
  js/admin.js                AJAX, CSRF, loader, modal, settings behavior
resources/views/             Admin pages, auth, components, errors
routes/
  web.php                    Authentication and admin routes
  console.php                Artisan command registration
tests/                       Feature tests
```

## Implemented Scope

- Authentication, administrator access control, admin layout, navigation, and reusable UI.
- Subreddit CRUD, search, filtering, pagination, activate/pause, and duplicate prevention.
- Manual community post JSON import with validation, duplicate skipping, and import logs.
- Canonical `reddit_posts` schema with transactional upserts and relationships.
- Admin-configurable dual-threshold qualification and pending-post rechecking.
- Community Posts dashboard with server-side filters, sorting, pagination, AJAX updates, and details.
- Manual DeepSeek analysis with structured reports, version history, token tracking, and encrypted
  provider settings.
- Dashboard and reporting modules for AI analyses, pain points, and business ideas.
- Manual subscription requests, admin review, admin-selectable activation dates, rejection,
  cancellation, renewal, expiration, registered-user listing, active-subscription workspace access, a
  centralized member dashboard/access-control service, and a modular service layer prepared for a future
  payment integration.

Comment collection was removed entirely. Legacy comment records and historical logs remain in the
database for compatibility but are not used by the current workflow.

Deferred: external market validation, advanced forecasting/scoring dashboards, exports, and notifications.

## Data Source Note

The application does not request source JSON endpoints. Existing collection history remains visible
under Collection Logs, and stored posts remain available for qualification, dashboards, reports, and
manual DeepSeek analysis.
