# Administrator Guide

## Subreddits

Add, edit, activate, pause, search, filter, and delete communities.

## JSON Import

Select a subreddit, paste a complete Reddit listing JSON response, and click **Import JSON**. The import
returns a summary of total, new, duplicate, invalid, and failed records. Qualification runs automatically.

## Reddit Posts

Browse stored posts with server-side search, subreddit, qualification, date, score, comment-count, and
AI-status filters; sorting; pagination; and AJAX refresh. Post details show content, engagement,
qualification, original Reddit link, and AI analysis state.

## AI Analysis

Configure the OpenAI-compatible provider under **Settings → AI provider**. Analysis is manual:

- **Analyze** creates version 1.
- **View Analysis** opens a cached report without another provider call.
- **Re-analyze** requires confirmation and creates a new version.
- Processing and failed states are shown separately.

The AI prompt uses the selected post's title, description, and engagement data. It does not use collected
comments.

## Qualification Settings

Configure non-negative **Minimum Upvotes** and **Minimum Comments**. Both must be met for qualification.
Pending posts can be rechecked with:

```bash
php artisan reddit:recheck-pending-posts
```

## Collection Logs

Historical logs remain available. Comment collection has been removed from the application.


## Subscription Packages

Packages are stored in the `subscription_packages` table and seeded by `SubscriptionPackageSeeder`.
The public homepage and account status page display active packages in `sort_order`.

- **Starter** — $29 monthly, 30 days; expiry is `starts_at + 30 days`.
- **Lifetime** — $99 one-time; no expiry.

Set `is_active = false` to hide a package without deleting it. Add new packages as rows; no application
code changes are required. Prices are never hardcoded in Blade views or controllers.

## Subscription Management

The **Subscription Management** section contains two pages:

- **Users** — every registered account with its role, email verification state, latest package, and
  latest subscription state. Search by name or email and filter members versus administrators.
- **Subscriptions** — every subscription record with status filters and user search.

### Reviewing requests

Open **Subscriptions** and choose **Review** for a single request.

- **Pending** — choose the activation date, approve and activate, or reject with an optional note.
- **Active** — renew a monthly subscription or cancel access.
- **Expired** — renew a monthly subscription to start a new 30-day period, or leave it expired.
- **Cancelled / Rejected** — no further action; the member may submit a new request.

Approval and renewal require an explicit checkbox confirming that payment or access approval was
verified outside the application. Selecting a package never marks it paid automatically.

For Starter, the expiration date is calculated automatically as the activation date plus 30 days. For
Lifetime, the activation date is stored and the expiration date remains empty. Activation also records
the activation timestamp, activating administrator, and optional admin note.

Members with an active subscription can access `/workspace`. Pending, expired, cancelled, and rejected
requests are redirected back to the account page. Run the expiration check manually with
`php artisan subscriptions:expire-overdue`; it also runs hourly when the scheduler is active.

## User Accounts

The public member access page at `/register` has horizontal Sign Up and Login tabs. Visitors register
with their full name, email address, password, and confirmation; existing members use the Login tab.
Administrators are identified by `users.usertype = Administrator` and sign in separately at `/login`.
Non-administrator accounts must use the member Login tab; the legacy `is_admin` column is not used for
authorization. New members are redirected to their account status page,
where they can request a Starter or Lifetime subscription. After member login, users are redirected to
their dashboard, which uses the public header/footer plus a left member menu for Dashboard, My Account,
and Billing. Active members see their plan summary and a feed of qualified product opportunities; each
headline opens a detail page with the community discussion and AI insight. Billing shows plan, dates,
manual activation notes, and subscription history.

### Email verification and member profile

Members manage their name and email at **Profile** (`/account/profile`). Email verification is controlled by
`AUTH_EMAIL_VERIFICATION` in `.env` (default `true`).

**`AUTH_EMAIL_VERIFICATION=true`** — registration sends a verification link and does not sign the member in.
Unverified members cannot sign in; the member login form shows a verification error and a resend action. The
verification link can be opened while signed out and redirects to the member login page after the address is
verified. Routes that also require a verified email: `/dashboard`, opportunity detail pages, `/workspace`,
`/billing`, `/account`, `/account/change-password`, and the subscription request/cancel endpoints.

**`AUTH_EMAIL_VERIFICATION=false`** — verification is not required. New members are marked verified at
registration and are signed in automatically. The profile page still shows the real status and a resend button
for any unverified account.

**Verifying and resending.** The link in the email (valid 60 minutes, `auth.verification.expire`) is a signed
URL. Tampered links, expired links, and links for an email address that has since changed are rejected. A
signed-in member cannot open another account's link. Guests may open their own link directly. Members resend
from the member login page after a failed sign-in or registration, from the verification notice, or from the
Profile page (**Resend verification email**, limited to 3 per minute). The email always goes to the member's
current primary address. If the mail server is down the member sees a retry message and the failure is logged
without addresses or links.

**Recovery for legacy/authenticated unverified sessions:** the verification notice, verify link, resend, logout,
`/account/profile` and the email-change routes remain reachable. Newly registered unverified members cannot sign
in; they use the resend action on the member login page. Confirming a new address marks the account verified.

**Changing email.** A new address is stored as pending and only replaces the sign-in address after the member opens
the link sent to it (single-use, 60 minutes), even when `AUTH_EMAIL_VERIFICATION=false`. The previous address is
notified. This is independent of primary-email verification.

**Administrators** are never blocked by the member check. Administrator routes keep their existing rules
(administrator role, plus a verified email when `AUTH_EMAIL_VERIFICATION=true`). Members cannot reach admin routes.

### Member password change

Members change their password at **Change Password** (`/account/change-password`). They enter the current password,
the new password, and its confirmation. The new password must follow the same policy as registration and password
reset: at least 8 characters with at least one letter and one number, matching the confirmation, and different from
the current password. A wrong current password is rejected with a generic message and nothing is changed. The
password is stored only as a Laravel bcrypt hash. The form requires login, CSRF protection and (when
`AUTH_EMAIL_VERIFICATION=true`) a verified email, and is limited to 5 attempts per minute per member.

**Sessions.** The member stays signed in on the current device (the session id is regenerated) and the
remember-me token is rotated. With the default `SESSION_DRIVER=database`, every other session for that member is
deleted, so other devices must sign in again. With any other session driver other devices stay signed in until their
session expires, because sessions cannot be looked up by user. The administrator password form (`/admin/change-password`) uses the same password policy but does not revoke other sessions.

### Account deletion requests

Members ask for deletion at **Delete Account** (`/account/deletion`). They must enter their current password and tick a
confirmation box; the page explains that nothing is deleted immediately, that an administrator must approve, and that
deletion may be irreversible. One open (pending or approved) request is allowed per member. A member can **cancel a
pending request** (a deliberate choice: it is reversible, owner-only and cheap); approved, rejected and completed
requests cannot be cancelled by the member. Unverified members can still request deletion even when
`AUTH_EMAIL_VERIFICATION=true`, and administrator accounts cannot request it.

Administrators review requests at **Deletion Requests** (`/admin/account-deletions`, filter by status).
- **Approve** records the decision, the approving admin and the time, and emails the member. It does **not** delete or
  deactivate the account.
- **Reject** requires a reason, which the member sees on their page and in the email.
- Each decision re-reads the request under a database lock and only works on a *pending* request, so a stale form or two
  admins acting at once cannot approve twice, reject after approving, or overwrite a decision.
- Emails (request received, admin alert, approved, rejected) are sent synchronously; a mail failure is logged without
  details and never blocks the request. Deactivated members receive no decision email.

**Executing a deletion (anonymisation).** On an *approved* request the administrator presses **Execute deletion**
(admin only, with a confirmation). Approval never does this. Execution runs in one transaction under row locks and:
- keeps the `users` row, so `subscriptions` keep their user relationship and full history (payment history is retained);
- sets the name to `Deleted Member`, the email to `deleted-<id>@deleted.invalid`, a random unknown password, `is_active = 0`,
  and clears email verification, the remember-me token and any pending email change;
- deletes the member's database sessions and any password-reset tokens for the old address, so they are signed out;
- marks the request `completed` and records `executed_at`.

It runs once: pending, rejected, cancelled and already-completed requests are refused, and administrator accounts can never
be anonymised. If any step fails nothing changes. After the commit a completion email is sent to the original address;
the address is held only in memory for that email and a mail failure does not undo the deletion. The anonymised account
cannot sign in or reset its password.

**Retention decisions and limitations.** `subscription_notifications` contains no personal data and is kept as is.
`subscriptions.admin_note` is free text written by administrators and is kept; do not put personal details there.
The `account_deletion_requests` record is kept as an audit trail. Reactivating an anonymised account from **Users** is
possible but pointless (no usable credentials); it is not blocked. Sessions are only removed with the database session
driver. This anonymises the application database; backups taken earlier still contain the original data and must be
handled by your backup retention routine.

### Member data export

Members download a copy of their own data at **Data Export** (`/account/export`). They enter their current password; the
file is generated immediately (no queue worker is needed), stored privately, and listed with its status.

**What is exported** (JSON, `format: json`, `version: 1.0`, ISO 8601 dates, UTF-8, built from an explicit allow-list):
- `export`: format, version, generated_at, member_id.
- `account`: id, name, email, pending_email, is_active, email_verified_at, created_at, updated_at.
- `subscriptions`: id, status, package (name, price, billing type, duration), starts_at, expires_at, activated_at, created_at.
- `account_deletion_requests`: id, status, requested_at, reviewed_at, rejection_reason, executed_at.

**Never exported:** password hash, remember token, email-change and password-reset tokens, sessions (IP address, device),
`usertype`, `subscriptions.admin_note` and `activated_by`, the reviewing administrator, and any other member's data.
There is no notifications section: the application stores no per-member notification history (emails are not kept;
`subscription_notifications` is an internal de-duplication log without a user link).

**Download security.** Files live on the private disk (`storage/app/private/member-exports/`, never the public disk or
web root) under a random 48-character name that contains no personal data. The only way to get a file is the signed-in
download route, which checks that the export belongs to the current member (another member's id returns 404), that it is
`completed`, not expired, and that the stored path is a plain file inside the export directory. Responses are
`attachment`, `no-store`, `nosniff`. Administrators cannot use this feature.

**Limits.** One export at a time: a new request is refused while one is being prepared or still available. Requests are
limited to 3 per hour per member; downloads to 20 per minute.

**Expiry and cleanup.** A completed export can be downloaded for `MEMBER_EXPORT_EXPIRY_HOURS` hours (default 24, see
`config/privacy.php`). The command `php artisan member-exports:cleanup` marks late exports `expired`, deletes the files of
expired and failed exports, and fails exports stuck in `processing` for 30 minutes. It is scheduled hourly in
`routes/console.php`, so the normal cron entry `* * * * * php artisan schedule:run` is required (see `docs/SCHEDULER.md`).
Without cron, expired files are not deleted automatically, but they can never be downloaded: expiry is also checked on
every download. Run the command by hand whenever needed; it is safe to repeat.

**Emails** (synchronous, failures only logged): "export ready" (links to the signed-in page, no contents, no attachment,
no direct download link) and "export failed". A mail failure never affects the export.

**Account deletion.** A member with a pending or approved deletion request can still export (they may want their data
first). When an approved deletion is executed, all of the member's exports are invalidated in the same transaction
(completed become `expired`, pending and processing become `failed`), their files are deleted right after the commit, and
a rollback leaves them untouched. An export that was being generated at that moment cannot complete, and its file is
removed. Deactivated and anonymised accounts cannot request exports.

**Limitations.** Backups taken while an export file existed contain that file. Exports are generated inside the web
request, which is fine for the current data size.

Pending accounts see an awaiting-approval message. Expired accounts see a renewal message and can submit a
new request. Active accounts can open `/workspace`. Access decisions are centralized in the subscription
access service and enforced by middleware; the admin area is unchanged.

Administrators can activate or deactivate member accounts from **Subscription Management → Users**. A
status change sends the member an email notification. Deactivated members cannot sign in, and any existing
session is ended on the next request. Reactivating the account restores access. Administrator accounts
cannot be deactivated.

Members can change their password from the **Change Password** item in the member sidebar or from My
Account. Password reset is available from the login screen. Email verification is controlled by
`AUTH_EMAIL_VERIFICATION` (default `true`). When enabled, registration sends a verification link and
unverified members cannot sign in until the address is verified.

## Change Password

Open the account menu at the top-right and choose **Change password**. Enter the current password,
the new password, and confirmation. New passwords require at least 8 characters. The password is stored
as a hash and the current session remains signed in.

The `users` table stores `usertype`; existing administrators are labeled `Administrator` by migration,
and newly seeded administrators receive the same label.
