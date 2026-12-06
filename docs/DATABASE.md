# Database Setup

Create the database:

```sql
CREATE DATABASE reddit_ideas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Run migrations and seed the initial administrator and subscription packages:

```bash
php artisan migrate --seed
```

## Main tables

- `users` — authentication and administrator accounts (see "Pending email change columns" below)
- `subscription_packages` — DB-driven Starter and Lifetime packages; prices, billing type, duration,
  features, active state, and display order
- `account_deletion_requests` — member account deletion requests and the admin decision (see below)
- `member_data_exports` — member data export requests and their private file reference (see below)
- `subscriptions` — member subscription requests and access history; status, package, start/expiry,
  activation timestamps, activating administrator, and admin note. Foreign keys reference `users` and
  `subscription_packages`; composite indexes support user/status and status/expiry filtering.
- `subreddits` — tracked communities
- `reddit_posts` — imported Reddit posts, engagement, raw data, qualification state
- `ai_analyses` — versioned AI reports
- `pain_points` — AI-generated pain points
- `business_ideas` — AI-generated product ideas
- `collection_logs` — historical import and legacy collection logs
- `settings` — qualification and AI settings
- `cache`, `jobs`, `failed_jobs` — Laravel infrastructure

`reddit_comments` and legacy comment columns remain in existing databases for compatibility. Comment
collection is removed and these records are not used by the current application.

## Pending email change columns (`users`)

Added by `2026_12_07_000000_add_pending_email_to_users_table`. All three are nullable and are `NULL` for
every existing account; the migration changes no existing data.

| Column | Type | Purpose |
|---|---|---|
| `pending_email` | `varchar(255)`, unique | The new address a member asked to switch to, normalized (trimmed, lowercase). |
| `pending_email_token` | `varchar(64)` | SHA-256 hash of the verification token. |
| `pending_email_expires_at` | `timestamp` | When the verification link stops working. |

- **Why the primary email is not replaced immediately.** `users.email` is the sign-in and notification address.
  Switching it before the new address is proven would let a typo lock a member out, or let someone point an
  account at an address they do not own. The old address stays the account email until the member opens the
  link sent to the new one. Then `email` is replaced, `email_verified_at` is set, and all three columns are
  cleared. This applies even when `AUTH_EMAIL_VERIFICATION=false`. A pending address is never treated as
  verified, and it is independent of primary-email verification (`email_verified_at`).
- **Token storage.** The raw token exists only in the emailed link. Only its SHA-256 hash is stored, and it is
  compared with `hash_equals`. A new request or a resend overwrites the hash, so earlier links stop working;
  a used link is gone because the columns are cleared. `pending_email_token` is hidden from model
  serialization.
- **Expiry.** The link is valid for 60 minutes, set by the constant `EmailChangeService::LINK_MINUTES`. This is
  separate from `auth.verification.expire`, which governs the primary-email verification link. An expired link
  is rejected, and the member can request a new one from the Profile page. Expiry is checked when the link is
  opened; expired rows are not purged automatically and are simply overwritten or cleared on the next request
  or confirmation.
- **Uniqueness.** The `users.email` unique index is unchanged. `pending_email` has its own unique index, and
  the request also rejects an address that is another account's current or pending email. If a competing
  account takes the address before confirmation, the change is refused and the pending columns are cleared.
- **Rollback.** The migration's `down()` drops the unique index and the three columns; it does not touch
  other data.

## Account deletion requests

Added by `2026_12_08_000000_create_account_deletion_requests_table`. A new table; no existing table changes.

| Column | Type | Purpose |
|---|---|---|
| `user_id` | FK `users`, cascade on delete | The requesting member (always taken from the session). |
| `status` | `varchar(20)`, default `pending` | `pending`, `approved`, `rejected`, `completed` (member anonymised), `cancelled`. |
| `rejection_reason` | `text`, nullable | Shown to the member when rejected. |
| `reviewed_by` | FK `users`, nullable, null on delete | The deciding administrator. |
| `reviewed_at` | `timestamp`, nullable | When the decision was made. |
| `executed_at` | `timestamp`, nullable | When the member was anonymised (`completed`). |

Indexes: `(user_id, status)` and `(status, created_at)`. MySQL has no partial unique index, so "one open request per
member" is enforced in `AccountDeletionService` inside a transaction holding a row lock on the user. Executing an approved request anonymises the member (users row kept, subscriptions untouched; see the Admin
Guide), so `user_id` never needs to cascade in normal use. It still cascades like `subscriptions.user_id` if a user row is
removed by hand, which would delete that user's request history too.

## Member data exports

Added by `2026_12_09_000000_create_member_data_exports_table`. A new table; no existing table changes. The exported JSON is
**not** stored in the database.

| Column | Type | Purpose |
|---|---|---|
| `user_id` | FK `users`, cascade on delete | The owner (always taken from the session). |
| `status` | `varchar(20)`, default `pending` | `pending`, `processing`, `completed`, `failed`, `expired`. |
| `file_path` | `varchar(255)`, nullable | Relative path on the private disk, e.g. `member-exports/<48 random chars>.json`; `NULL` once the file is deleted. Hidden from serialization. |
| `completed_at` | `timestamp`, nullable | When the file was fully written. |
| `expires_at` | `timestamp`, nullable | End of the download window (`MEMBER_EXPORT_EXPIRY_HOURS`). |
| `failure_reason` | `varchar(60)`, nullable | A short code (`generation_failed`, `account_anonymised`, `stale`), never an exception message. |

Indexes: `(user_id, status)` and `(status, expires_at)`. See the Admin Guide for the workflow, expiry and cleanup.
