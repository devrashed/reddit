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

Pending accounts see an awaiting-approval message. Expired accounts see a renewal message and can submit a
new request. Active accounts can open `/workspace`. Access decisions are centralized in the subscription
access service and enforced by middleware; the admin area is unchanged.

Administrators can activate or deactivate member accounts from **Subscription Management → Users**. A
status change sends the member an email notification. Deactivated members cannot sign in, and any existing
session is ended on the next request. Reactivating the account restores access. Administrator accounts
cannot be deactivated.

Members can change their password from the **Change Password** item in the member sidebar or from My
Account. Password reset is available from the login screen. Email verification is optional and controlled
by `AUTH_EMAIL_VERIFICATION`; when enabled, registration sends a verification link and unverified users
are directed to the verification notice.

## Change Password

Open the account menu at the top-right and choose **Change password**. Enter the current password,
the new password, and confirmation. New passwords require at least 8 characters. The password is stored
as a hash and the current session remains signed in.

The `users` table stores `usertype`; existing administrators are labeled `Administrator` by migration,
and newly seeded administrators receive the same label.
