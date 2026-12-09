নিচের content-টা project root-এ CLAUDE.md নামে save করুন। Claude Code এই file project শুরুতেই পড়ে পুরো application, architecture, limitations এবং remaining tasks বুঝতে পারবে।

# CLAUDE.md — Unique Biz Idea

## 1. Project Mission

Build and maintain a professional, simple, scalable Laravel SaaS application called
**Unique Biz Idea** (rebranded from **Opportunity Radar** / **Reddit Business Lab**).

The product turns community discussions into:
- validated customer pain points
- product/business ideas
- subscription-based member opportunities

Current status: Phase 1–8 core implementation is complete and tested.
Your job is to complete the remaining production/business tasks without breaking
existing functionality.

---

## 2. Golden Rules — Do Not Violate

1. Inspect the existing code before editing.
2. Do not rewrite unrelated code or architecture.
3. Do not break the existing Community/Admin dashboard.
4. Do not integrate Stripe, PayPal, SSLCommerz, or any payment gateway.
5. Manual subscription activation must remain manual.
6. Do not automatically mark a subscription as paid.
7. Do not reintroduce automatic URL collection or comment collection.
   Community posts are imported through the manual JSON Import flow.
8. Keep the application simple; avoid overengineering and unnecessary packages.
9. Use database-driven configuration where appropriate; do not hardcode prices.
10. Preserve the usertype-based admin rule:
    - `users.usertype = Administrator` → administrator
    - `users.usertype != Administrator` → member
    - `users.is_admin` is legacy and must not be used for authorization.
11. Member access decisions must stay centralized in `SubscriptionAccessService`.
12. Users must never access another user's private data.
13. Admin routes must remain protected by auth + administrator middleware.
14. Add tests for every behavior change.
15. Run `php artisan test` and `./vendor/bin/pint --test` before finishing.
16. Do not commit, reset, or discard changes unless the user explicitly asks.
17. Do not make destructive database changes without a backup and user approval.
18. Work one task at a time; finish, test, document, then move to the next.

---

## 3. Stack and Environment

- PHP 8.2+
- Laravel 12
- MySQL/MariaDB
- Blade templates
- Bootstrap 5 + Bootstrap Icons + jQuery
- No Node build step; frontend assets are CDN/fixed CSS/JS
- PHPUnit
- Laravel Pint

Local environment:
- XAMPP path: `/Applications/XAMPP/xamppfiles/htdocs/reddit`
- Local app database: `reddit_ideas` on `127.0.0.1:3306`
- Port `3307` has an older stale database; do not use it unless explicitly asked.
- `.env` is local/gitignored; do not commit secrets.
- Tests use the configured test database (SQLite), not the local MySQL data.
- Default local mailer is `log`; real email requires SMTP/transactional email setup.
- Scheduler command is registered but cron must run in production.

---

## 4. Current Implemented Functionality — Preserve It

### Public site
- Homepage `/` with hero, features, workflow, DB-driven pricing, FAQ, footer.
- Privacy Policy and Terms pages.
- Login / Get Started CTAs open the member access page.
- Footer has member and admin login links.

### Authentication
- `/register` is the member access page with horizontal Sign Up / Login tabs.
- `/login` is administrator-only.
- `/member/login` is member login endpoint.
- `users.usertype` is the authoritative role source.
- Administrators must use `/login`; members must use the member login tab.
- Password reset with Laravel password broker.
- Configurable email verification via `AUTH_EMAIL_VERIFICATION`.
- Member self-service password change at `/account/change-password`.
- Login throttling, CSRF, validation, remember-me.

### Subscriptions
- DB-driven `subscription_packages`:
  - Starter: $29 monthly, 30 days
  - Lifetime: $99 one-time, no expiry
- Manual subscription request/approval flow.
- Statuses: `pending`, `active`, `expired`, `cancelled`, `rejected`.
- Admin can approve/activate, reject, cancel, renew, and set activation date.
- Admin must manually confirm payment/access approval outside the application.
- Activation stores `starts_at`, `expires_at`, `activated_at`, `activated_by`, `admin_note`.
- Expiry command: `subscriptions:expire-overdue`; scheduled hourly.
- One pending/active subscription per member enforced in service transaction.
- Centralized `SubscriptionAccessService` + `subscription.active` middleware.
- Member dashboard `/dashboard`, opportunity detail, `/billing`, `/account`, `/workspace`.
- Starter and Lifetime currently receive the same dashboard/feed/UI.
- Member account activation/deactivation:
  - `users.is_active`
  - Admin can activate/deactivate member accounts
  - Email notification on status change
  - Deactivated users cannot log in
  - Existing sessions are revoked on next request
  - Administrator accounts cannot be deactivated

### Admin
- `/admin` dashboard with Community/AI metrics.
- Community Posts:
  - search/filter/sort/pagination
  - view details
  - analyze / re-analyze
  - single delete
  - bulk delete with checkboxes
- Pain Points and Business Ideas admin views.
- Subreddits CRUD and status management.
- Manual Community JSON Import.
- AI Analyses and Collection Logs.
- Registered Users page:
  - search/role filter
  - latest subscription
  - account status (active/deactivated)
  - subscription records link
  - activate/deactivate member
- Subscription Management:
  - all subscription records
  - status filter/search
  - review page
  - activate/reject/cancel/renew
  - activation date, admin note, manual confirmation
- Settings:
  - qualification thresholds
  - AI provider/base URL/model/API key
  - AI timeout/content limit
- Admin change password.
- System status endpoint.

### AI analysis
- OpenAI-compatible Chat Completions client.
- Current provider can be River AI/DeepSeek/OpenRouter/other OpenAI-compatible gateways.
- Official Anthropic API is NOT directly supported; it requires an adapter or an
  OpenAI-compatible proxy/gateway.
- Prompt builder creates evidence-based pain point + business idea JSON.
- Required schema and validation live in:
  - `app/Services/Ai/DeepSeekPromptBuilder.php`
  - `app/Support/AnalysisReportSchema.php`
  - `app/Services/Ai/DeepSeekClient.php`
- Persistence:
  - `app/Services/Ai/AnalysisInsightPersister.php`
  - writes `pain_points` and `business_ideas`

---

## 5. Important Database Model

### `users`
- id, name, email, password
- email_verified_at
- usertype (`Administrator` / `User`)
- is_admin (legacy; do not use for authorization)
- is_active (1 active, 0 deactivated)
- remember_token, timestamps

### `subscription_packages`
- id, name, slug
- price
- billing_type (`monthly` / `one_time`)
- duration_days (nullable for Lifetime)
- description, features JSON
- is_featured, badge, is_active, sort_order
- timestamps

### `subscriptions`
- id, user_id, package_id
- status (`pending|active|expired|cancelled|rejected`)
- starts_at, expires_at
- activated_at, activated_by
- admin_note
- timestamps

### Community / AI tables
- `subreddits`
- `reddit_posts`
- `reddit_comments` (legacy; comments collection removed)
- `ai_analyses`
- `pain_points`
- `business_ideas`
- `collection_logs`
- `settings`
- `ai_provider_configs`

### Standard Laravel tables
- sessions, cache, cache_locks, jobs, job_batches, failed_jobs,
  password_reset_tokens, migrations

Relationships:
- User hasMany Subscription
- User hasOne latestSubscription
- Subscription belongsTo User / SubscriptionPackage / activatedBy User
- RedditPost hasMany AiAnalysis / comments
- AiAnalysis hasOne PainPoint / BusinessIdea
- PainPoint belongsTo source RedditPost / AiAnalysis
- BusinessIdea belongsTo PainPoint / source RedditPost / AiAnalysis

---

## 6. Key Files and Responsibilities

### Routing
- `routes/web.php` — public, member, auth, admin routes
- `routes/console.php` — scheduled subscription expiry command

### Authentication
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- `app/Http/Requests/Auth/LoginRequest.php`
- `app/Http/Controllers/Auth/RegisteredUserController.php`
- `app/Http/Controllers/Auth/PasswordResetLinkController.php`
- `app/Http/Controllers/Auth/NewPasswordController.php`
- `app/Http/Controllers/AccountPasswordController.php`
- `app/Http/Middleware/EnsureUserIsActive.php`
- `app/Http/Middleware/EnsureUserIsAdmin.php`

### Subscription
- `app/Services/Subscriptions/SubscriptionService.php`
- `app/Services/Subscriptions/SubscriptionAccessService.php`
- `app/Services/Subscriptions/SubscriptionAccess.php`
- `app/Http/Middleware/EnsureActiveSubscription.php`
- `app/Http/Controllers/Admin/SubscriptionController.php`
- `app/Http/Controllers/Admin/UserController.php`
- `app/Http/Controllers/AccountSubscriptionController.php`
- `app/Http/Controllers/MemberBillingController.php`
- `app/Http/Controllers/UserDashboardController.php`
- `app/Http/Controllers/MemberOpportunityController.php`
- `app/Notifications/AccountStatusChangedNotification.php`
- `app/Console/Commands/ExpireOverdueSubscriptions.php`

### Community / AI
- `app/Http/Controllers/Admin/RedditPostController.php`
- `app/Http/Controllers/Admin/RedditImportController.php`
- `app/Services/Reddit/PostQualificationService.php`
- `app/Services/Reddit/PostQualificationSettings.php`
- `app/Services/Reddit/RedditJsonImportService.php`
- `app/Services/Reddit/RedditPostQueryService.php`
- `app/Services/Ai/RedditPostAnalysisService.php`
- `app/Services/Ai/DeepSeekPromptBuilder.php`
- `app/Services/Ai/DeepSeekClient.php`
- `app/Services/Ai/AiSettings.php`
- `app/Services/Ai/AiProviderSettings.php`
- `app/Support/AnalysisReportSchema.php`
- `app/Services/Ai/AnalysisInsightPersister.php`

### Layouts / UI
- `resources/views/components/layouts/public.blade.php`
- `resources/views/components/layouts/admin.blade.php`
- `resources/views/components/member/nav.blade.php`
- `public/css/site.css`
- `public/css/admin.css`
- `public/js/site.js`
- `public/js/admin.js`

---

## 7. Key Routes

### Public
- `/`
- `/privacy-policy`
- `/terms-and-conditions`

### Auth
- `/register`
- `/register` POST
- `/login` (admin only)
- `/member/login` (members)
- `/forgot-password`
- `/reset-password/{token}`
- `/verify-email`
- `/logout`

### Member
- `/dashboard`
- `/dashboard/opportunities/{redditPost}`
- `/billing`
- `/account`
- `/account/change-password`
- `/account/subscription`
- `/account/subscription/{subscription}/cancel`
- `/workspace`

### Admin
- `/admin`
- `/admin/community-posts`
- `/admin/pain-points`
- `/admin/business-ideas`
- `/admin/communities`
- `/admin/community-import`
- `/admin/ai-analysis`
- `/admin/collection-logs`
- `/admin/users`
- `/admin/users/{user}/status`
- `/admin/subscriptions`
- `/admin/settings`
- `/admin/change-password`
- `/admin/system/status`

---

## 8. Testing and Quality

Current baseline:
- 299 tests passing
- 1714 assertions
- Laravel Pint passing

Commands:
```bash
php artisan test
./vendor/bin/pint --test
php artisan route:list
Test areas already covered:

homepage, pricing, responsive markers, navigation, CTAs
registration, duplicate email, login, logout, password validation
password reset, email verification, member change password
protected routes and admin-only authorization
subscription selection, pending request, activation, rejection, cancellation
Starter expiry, Lifetime no expiry, renewal, expiration
deactivated account login block, session revocation, status notifications
bulk/subscription access, user data isolation
Community import, qualification, AI analysis workflow, admin pages
Do not reduce coverage. Add feature tests for every new task. Use Notification::fake() for email tests. Use RefreshDatabase. Do not test with production data.

9. Current Remaining Work — Prioritized
P1 — Functional Completeness
Subscription lifecycle email notifications
New subscription request received
Admin alert for new request
Approved / rejected / cancelled / renewed
Expiry reminder and expired notification
Use Laravel Notifications
Add scheduler for reminders if needed
Test with Notification::fake()
Admin Package Management
Create/edit/deactivate subscription packages
Price, billing type, duration, description, features, badge, sort order
Database-driven; no hardcoded prices
Admin UI + FormRequest + service + tests
Admin User/Role Management
Promote/demote usertype between Administrator and User
Protect last administrator
Optional user password reset
Preserve usertype authority
Admin-only tests
Member Profile Self-Service
Edit name/email
Account deletion or deactivation request
Data export request
Email uniqueness and verification safety
Manual Payment Audit
Store manual payment verification:
payment_verified_at
verified_by
payment reference
admin note
Do NOT integrate a payment gateway
Show manual payment history in billing
Optional invoice/receipt
AI Criteria Expansion
Add criteria such as:
pain severity
frequency/recurrence
urgency
willingness-to-pay signal
competitive gap
automation opportunity
build complexity
opportunity confidence
Update prompt, schema, validation, persistence, UI
Add migrations if storing new columns
Keep facts vs interpretations vs hypotheses separate
Opportunity Feed Source Decision
Current member feed uses qualified community posts.
Decide whether it should use AI BusinessIdea records instead.
If changed, align:
dashboard feed
detail page route/controller/view
tests
member navigation labels
Admin Subscription/Revenue Metrics
Pending requests
Active/expired subscriptions
Expiring soon
Starter/Lifetime revenue totals
Recent requests
P2 — Production Readiness
SMTP/transactional email configuration
Queue worker if moving AI/email async
Cron for subscriptions:expire-overdue and reminders
Database backup + restore procedure
Monitoring/error tracking
Log rotation and storage permissions
CI: tests + Pint on push
HTTPS, secure cookies, APP_URL, trusted proxies
Admin 2FA/audit log (recommended)
Remove stale 3307 DB usage; 3306 is canonical
Legacy is_admin cleanup/sync
Database-level single-active-subscription constraint (optional hardening)
P2 — Quality, UX, Legal
Browser E2E tests (Playwright/Dusk) for desktop/mobile
Accessibility audit
SEO/meta/OG tags and sitemap
Cookie consent if required
Privacy/legal review
Admin CSV/PDF exports
Invoice/receipt PDFs
Opportunity search/bookmarking
Out of Scope — Do Not Implement Unless Asked
Payment gateway integration
Automatic URL collection
Comment collection
Complex microservices or unnecessary abstractions
10. Working Process for Every Task
Read the relevant files first.
Check git status; preserve existing uncommitted work.
Run the current test suite to establish a baseline.
Make the smallest coherent change.
Add/update feature tests.
Run:
php artisan test
./vendor/bin/pint --test
If database changes:
create a migration
backup local DB first
run php artisan migrate --force
verify on reddit_ideas at 3306
Update documentation:
README.md
docs/ADMIN_GUIDE.md
other relevant docs
Summarize:
files changed
behavior changed
tests added
any remaining caveats
Do not commit unless the user explicitly asks.

11. First Actions for Claude Code
Before writing any code:

git status
php artisan test
./vendor/bin/pint --test
php artisan route:list
Read:

README.md
docs/ADMIN_GUIDE.md
docs/PAYMENT_INTEGRATION.md
routes/web.php
app/Services/Subscriptions/SubscriptionAccessService.php
app/Services/Subscriptions/SubscriptionService.php
app/Http/Controllers/Admin/UserController.php
app/Http/Controllers/Admin/SubscriptionController.php
app/Services/Ai/DeepSeekPromptBuilder.php
app/Services/Ai/DeepSeekClient.php
app/Services/Ai/AnalysisInsightPersister.php
Then report:

current test baseline
any existing uncommitted changes
recommended first task
wait for approval before implementation
12. Definition of Done per Task
A task is complete only when:

Existing admin/community/AI functionality is not broken.
New behavior has feature tests.
Full test suite passes.
Pint passes.
Database migrations are applied safely.
Docs are updated.
User data isolation is preserved.
No payment gateway or auto-paid behavior was added.
Controller/service code follows existing conventions.
Modified files are summarized clearly.
