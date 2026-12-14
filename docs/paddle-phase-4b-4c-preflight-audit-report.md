# Paddle Phase 4B Migration & Phase 4C Security Preflight Audit

Branch: `remaintask` · Mode: **strictly read-only audit** · Result: **Decision A — ready for local migration** (local `reddit_ideas` database only).

Evidence tags used throughout: **[DB]** verified by database query · **[CODE]** verified by code inspection · **[TEST]** verified by automated test · **[N/V]** not verified · **[REC]** recommendation only.

---

## 0. What was done in this phase

This phase was an audit only. No fixes were made.

### 0.1 Work performed

| # | Step | How | Mutating? |
|---|---|---|---|
| 1 | Confirmed branch and working tree | `git branch`, `git status` | No |
| 2 | Confirmed which database the tests use | read `phpunit.xml` (sqlite `:memory:`) | No |
| 3 | Confirmed which database the app uses | read `.env` DB keys (password masked), `artisan about` | No |
| 4 | Read the pending migration and the two migrations that created `subscription_checkouts` | file reads | No |
| 5 | Read the app's definitions of subscription status, provider and "currently active" | `SubscriptionStatus`, `Subscription::scopeCurrentlyActive`, provider migration | No |
| 6 | Ran one read-only SQL script (SELECT / SHOW / `information_schema` only) after setting `SET SESSION TRANSACTION READ ONLY` and confirming `tx_read_only = 1` | `artisan tinker --execute` with a script kept outside the repo | No (session was read-only) |
| 7 | Checked schema, indexes, foreign keys, migration history, data integrity, legacy-subscriber counts | same script | No |
| 8 | Listed all routes with middleware and analysed them | `artisan route:list --json` | No |
| 9 | Read middleware, controllers and views that expose or gate paid data | file reads | No |
| 10 | Re-read the Phase 4B activation service, transaction handler, lifecycle handler, webhook ingestor and processor | file reads | No |
| 11 | Inspected the scheduler, commands, README cron documentation | `artisan schedule:list`, file reads | No |
| 12 | Checked Paddle configuration key names and price-mapping data (names/counts only, no values) | `.env` key names, SELECT counts | No |
| 13 | Ran the full test suite (isolated sqlite in-memory) and Pint in check mode | `artisan test`, `pint --test` | No (isolated DB) |

### 0.2 What was NOT done (as required)

- No `migrate`, `migrate:fresh`, `migrate:rollback`, `migrate:refresh` or `db:seed`.
- No INSERT / UPDATE / DELETE / DROP / ALTER / TRUNCATE; no database created or altered.
- No source, test, migration, `.env` or Paddle-configuration changes. The only files written were scratch scripts outside the repository, plus this report.
- No checkout, webhook, payment or email was triggered.
- Nothing was committed or pushed. Phase 4D was not started.

---

## 1. Executive summary

- The pending migration is **safe** for the current database: `subscription_checkouts` has **0 rows**, there are **no duplicate** or orphaned `subscription_id` values, the column types match, and neither the new column nor the new index exists yet.
- Phase 4C's unconditional verified-email rule affects **nobody** in this database (0 active manual subscriptions; the single member is verified).
- Both routes that expose paid functionality are gated correctly, with `AUTH_EMAIL_VERIFICATION` on or off.
- The 4B/4C payment path **depends on the pending migration**: the webhook handler writes `payment_details` and the activation service reads it, so a real payment would fail against today's schema.
- Before a Sandbox E2E test, two things are missing, neither being a migration problem: `.env` has no `PADDLE_*` keys, and `subscription_package_prices` has 0 rows.
- Warnings (non-blocking): stale "manual activation" copy on two pages, and the README lacks the system-cron instructions and the Paddle scheduler commands.

## 2. Git branch and working tree

- **[CODE]** Branch `remaintask`, last commit `eee149d`.
- 62 paths changed or untracked (modified files plus the untracked Phase 4A/4B/4C files and the pre-existing `__MACOSX/`). Nothing is committed.

## 3. Database identity and engine

| Item | Value | Evidence |
|---|---|---|
| Connection | `mysql`, 127.0.0.1:3306 | [CODE] `.env` (secrets masked) |
| Database | `reddit_ideas` | [DB] |
| Server | MariaDB 10.11.19 | [DB] |
| `APP_ENV` | `local` | [CODE] |
| Table engine / collation | InnoDB / `utf8mb4_unicode_ci` | [DB] |
| Session guard | `tx_read_only = 1` | [DB] |
| Test database | sqlite `:memory:` (isolated) | [CODE] `phpunit.xml` |

## 4. Pending migration inspection

`2026_12_12_100000_add_payment_details_and_unique_subscription_to_subscription_checkouts_table`

- **[CODE]** `up()`: adds nullable JSON `payment_details`; adds unique index `checkouts_subscription_unique` on `subscription_id`.
- **[CODE]** `down()`: if `checkouts_subscription_id_index` is missing it adds that plain index first, then drops the unique index and the column.
- **[DB]** It is the **only** pending migration. It has no row in `migrations` (50 rows, max batch 13).

## 5. Existing schema and indexes (`subscription_checkouts`)

**[DB]**
- `subscription_id`: `bigint(20) unsigned NULL`, same type as `subscriptions.id`.
- Foreign key `subscription_checkouts_subscription_id_foreign` → `subscriptions`, ON DELETE SET NULL. Its implicit non-unique index of the same name is the only index on that column.
- Other indexes: primary key, `checkouts_provider_transaction_unique`, `checkouts_user_status_index`, unique `idempotency_key`, package FK index.
- `payment_details`, `checkouts_subscription_unique` and `checkouts_subscription_id_index` do **not** exist.

**Unique index with the foreign key.** On MySQL/MariaDB a new unique index on an FK column replaces the FK's implicit index, which is why `down()` re-adds a plain index first.
- **[REC]** `down()` restores an equivalent index under the name `checkouts_subscription_id_index`, not the original `…_foreign` name (cosmetic drift only).
- **[N/V]** My Phase 4B notes say up/down was cycled three times on a throwaway database on the local MySQL server, but the server version was not recorded, and it was not re-run here because that would have required creating a database.

## 6. Duplicate `subscription_id` query

**[DB]** `SELECT subscription_id, COUNT(*) FROM subscription_checkouts WHERE subscription_id IS NOT NULL GROUP BY subscription_id HAVING COUNT(*) > 1` → **0 groups**.

## 7. Foreign-key integrity and data checks

**[DB]**

| Check | Result |
|---|---|
| Total checkouts | **0** |
| Checkouts linked to a subscription | 0 |
| Orphan `subscription_id` / `user_id` / `package_id` | 0 / 0 / 0 |
| Checkouts in paid / needs_review / completed | 0 |
| Invalid JSON in `package_snapshot` | 0 |
| Subscriptions with missing user / package | 0 / 0 |
| Users with more than one active-status subscription | 0 |

### Migration risk classification: **SAFE**

Evidence: empty target table, no duplicates, no orphans, matching column type, no pre-existing column or index conflict.

- **Failing halfway:** MariaDB DDL is not transactional. The migration issues two ALTERs; if the second failed, `payment_details` would remain and the migration would not be recorded, so a re-run would then fail on the existing column. With an empty table the unique index cannot fail on data. **[REC]** On a populated database, run the duplicate query first.
- **Rollback loses:** `payment_details` (verified-payment facts for checkouts that are paid but not yet activated). They could be rebuilt from `paddle_webhook_events.payload`. The FK is not endangered, because `down()` adds an index before dropping the unique one.
- **Backup:** not strictly required here (empty table). **[REC]** Take a `mysqldump` anyway; it is mandatory for any non-empty database.

## 8. Legacy manual-subscriber impact (counts only)

**[DB]** Status values: `pending | active | expired | cancelled | rejected`. Provider value: `manual`. "Currently active" follows `Subscription::scopeCurrentlyActive` (status active, started, not expired).

| Check | Count |
|---|---|
| Total subscriptions (1 pending, manual) | 1 |
| Active manual subscriptions (by status / currently valid) | 0 / 0 |
| **Currently active manual, user email unverified (would lose access)** | **0** |
| Pending manual / of those with unverified user | 1 / 0 |
| Inactive users with active manual subscriptions | 0 |
| Active-status but past expiry | 0 |
| Subscriptions with inconsistent user relationship | 0 |
| Users total / members / unverified members / inactive members | 2 / 1 / 0 / 0 |

**Impact:** none in this database.

**[REC]** Safe remediation for any other environment: run the same count first; if above zero, have those users verify through the normal flow (or have an admin verify specific accounts deliberately after confirming ownership). Never bulk auto-verify.

## 9. Paid-route security matrix

**[CODE]** from `route:list` and the middleware sources. There is no API routes file (only `web`, `webhooks`, `console`). `EnsureUserIsActive` is appended to the whole web group, so inactive users are logged out on every request.

| Route | Method | Auth | Email verification | Active subscription | Result |
|---|---|---|---|---|---|
| `workspace` | GET | yes | flag-dependent middleware + always-on inside `hasAccess` | **yes** (`subscription.active`) | **PASS** |
| `dashboard/opportunities/{post}` | GET | yes | same | **yes** | **PASS** |
| `dashboard` | GET | yes | flag-dependent | feed only when `hasAccess` (null otherwise; view also gates) | **PASS** |
| `account` | GET | yes | flag-dependent | none; own plan data only | PASS |
| `billing` | GET | yes | none (intended) | none; own checkout/plan data only | PASS |
| `account/checkout` | POST | yes | none (intended) | none; server-side guards | PASS |
| `account/checkout/continue` | GET | yes | none (intended) | none; display only | PASS |
| `account/checkout/result` | GET | yes | none | display only | PASS |
| `account/subscription`, `…/cancel` | POST | yes | flag-dependent | cancel is pending-only and owner-checked | PASS |
| `account/export*` | GET/POST | yes | none | own data only (export builder reads no posts/analyses) | PASS |
| `webhooks/paddle` | POST | HMAC signature | n/a | n/a | PASS |
| `admin/*` (62 routes) | all | `admin` + permission | n/a | admin-only | outside member paid scope |

- **[TEST]** `hasAccess` requires active user + verified email + current subscription regardless of the flag. Tests cover flag on and off, HTML and JSON (403), for workspace, opportunity and dashboard.
- No paid JSON endpoints exist; no route or controller bypasses the gate; no paid data is rendered without a `hasAccess` check.
- **WARNING (copy only):** `member/workspace.blade.php:98` says "activated manually by an administrator", which also shows for Paddle subscribers. `account/status.blade.php` (~lines 185, 300) still says "Manual activation is also available" and "No payment gateway…".

## 10. Phase 4B activation audit

All **[CODE]** unless noted.

| Requirement | Result |
|---|---|
| Only a valid signed webhook confirms payment | **PASS** — SDK HMAC verification with timestamp tolerance; 403 before any parsing; browser result page is display-only **[TEST]** |
| Payment matched to the local checkout | **PASS** — environment, checkout id / user id / idempotency reference, customer, price id + package mapping, currency, totals, subscription-id rule; any mismatch → `needs_review` |
| Package **snapshot** price used | **PASS** — expected amount comes from `package_snapshot`, cross-checked with the stored amount; no discounts accepted |
| Duplicate deliveries cannot duplicate subscriptions | **PASS** — unique `provider_event_id`, atomic claim, idempotent locked activation **[TEST]** |
| `activateIfReady()` checks payment and email | **PASS** — requires status `paid`, `hasVerifiedEmail()` (never the flag) and `is_active` |
| Verification triggers activation | **PASS** — `Verified` listener + minute sweep **[TEST]** |
| Activation is atomic | **PASS** — one DB transaction, lock order user → checkout |
| Manual subscriptions not overwritten | **PASS** — existing pending/active → `needs_review`, no second subscription |
| Refund / chargeback cannot restore access | **PASS** — full refund/chargeback revokes; later Paddle events cannot undo; reversed adjustments go to review |
| Retries / scheduler compatible | **PASS** — 8 attempts with backoff, stale `processing` claims re-claimed |

**Dependency on the pending migration — HIGH until applied.** `PaddleTransactionEventHandler` writes `payment_details` and `PaddleActivationService` reads it. Against today's schema a real `transaction.completed` would throw, retry, and end `failed`. **[N/V]** Not triggered, per the rules.

## 11. Phase 4C registration and checkout audit

**[CODE]** + **[TEST]** (48 dedicated tests):
- Guest pricing CTA carries only the package slug.
- Slug validated against active packages on GET and POST; array input rejected.
- Client price, currency, interval, package id and price id are ignored.
- Unverified users can start checkout; inactive users cannot start or resume (JSON 403 / HTML login redirect).
- Ownership enforced server-side (user-scoped, locked); Billing shows only the user's own records (cross-user test).
- Duplicate submissions reuse the same checkout.
- Closing or cancelling the overlay never activates and writes no record; the checkout stays `created` until its 30-minute expiry.
- Paid-but-unverified users get no paid features (tested in both orders).
- Manual and Paddle requests block each other.

## 12. Scheduler and operational readiness

**[CODE]** `schedule:list` shows five registered tasks, four of them with `withoutOverlapping(10)`:
- `paddle:process-webhooks` every minute (also runs the activation sweep)
- `subscriptions:expire-overdue`, `subscriptions:send-expiry-reminders`, `member-exports:cleanup` hourly
- `paddle:cleanup-checkouts` hourly (expires stale `processing` checkouts only)

Assessment:
- Overlap is prevented; a killed run cannot block later ones (10-minute lock), and stale `processing` events are re-claimed.
- Stuck paid checkouts: webhooks are processed after the response, `Verified` triggers activation, and the sweep covers misses. A checkout can only stay stuck if the scheduler never runs. Expired `created` checkouts block nothing because blocking is date-based.
- **WARNING:** `README.md` documents only `schedule:work` / `schedule:list`; it has no system cron line (`* * * * * php artisan schedule:run`) and does not mention the Paddle commands. Shared hosting needs that cron entry.
- No queue worker is needed for any Paddle path (`QUEUE_CONNECTION=database` is not relied on).
- **[N/V]** The target hosting environment was not checked; real SMTP delivery of the verification email was not tested.

## 13. Test results

**[TEST]** Run against sqlite `:memory:` (isolated):
- **858 tests, 4,972 assertions, 0 failures.**
- Includes Phase 4A (ingestion, 20), 4B (payment processing 46, lifecycle 18, end-to-end 5) and 4C (registration/checkout workflow, 48).
- Manual-subscription regression tests (e.g. `SubscriptionWorkflowTest`) are in the suite and pass.
- `pint --test`: **passed**.

## 14. Risk register

| # | Risk | Severity | Evidence |
|---|---|---|---|
| R1 | 4B/4C payment path fails until the migration is applied | High for E2E; none today | [CODE] |
| R2 | No `PADDLE_*` keys in `.env`; `subscription_package_prices` has 0 rows → checkout reports "temporarily unavailable" | Blocks E2E only | [CODE] [DB] |
| R3 | Stale "manual activation" copy on workspace and account pages | Low (copy) | [CODE] |
| R4 | README lacks cron and Paddle scheduler instructions | Medium on shared hosting | [CODE] |
| R5 | Legacy unverified users with active subscriptions in other environments | Medium; 0 here | [DB] local only |
| R6 | MariaDB DDL is non-atomic | Negligible with an empty table | [CODE] |
| R7 | Rollback drops `payment_details` and renames the FK index | Low | [CODE] |
| R8 | No real browser/Sandbox E2E; no real email delivery tested | Open | [N/V] |

## 15. Required preconditions

**Before migrating the local database:** none blocking. **[REC]** Take a `mysqldump` of `reddit_ideas`; the migration is then applied by you.

**Before a Sandbox E2E test:** apply the migration; add the `PADDLE_SANDBOX_*` keys to `.env`; create the price mappings (a `PaddlePackagePriceSeeder` exists and was **not** run); expose the webhook URL; run the scheduler or cron.

**Before any other environment:** re-run the duplicate-ID query and the legacy-user count.

## 16. Migration readiness decision

### **A. READY FOR LOCAL/STAGING MIGRATION** — scoped to the local `reddit_ideas` database

Basis: 0 checkouts, 0 duplicates, 0 orphans, no schema conflict, matching column type, clean 858-test suite. The warnings (R3, R4, R8) do not affect the migration. This decision says nothing about staging or production data, which was not examined.

## 17. Recommended next steps

1. Back up the database; you apply the migration.
2. Configure sandbox keys and price mappings.
3. Run the browser Sandbox E2E using the manual steps in the Phase 4C report.
4. Fix the stale copy (workspace and account pages) and document the cron entry in the README.

**Stopped here.** No migration applied, nothing fixed, nothing committed, Phase 4D not started. Awaiting your explicit approval.
