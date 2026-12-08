# Phase 2 Report: Subscription Email Notifications (Core)

Date: 2026-12-06 · Status: Complete, awaiting review · Phase 3 not started

## 1. Result

| Check | Result |
|---|---|
| `php artisan test` | 306 passed, 1735 assertions (baseline was 300) |
| New tests | 6 (`tests/Feature/SubscriptionNotificationTest.php`) |
| `./vendor/bin/pint --test` | Passed |
| Database changes | None (no migration, no schema change) |
| `.env` | Not modified; `MAIL_MAILER=log` kept |
| Unrelated AI persister changes | Not touched |

## 2. Decisions applied

- Admin alerts go to all active users where `isAdministrator()` is true. No hardcoded address.
- A confirmation email goes to the member and an alert to administrators on every request.
- Reminders at 7, 3 and 1 day(s), and the tracking table, are Phase 3.
- Delivery is synchronous (no queue worker needed on shared hosting).

## 3. Files created

| File | Purpose |
|---|---|
| `app/Notifications/SubscriptionMailNotification.php` | Shared base: greeting, signature, package line, access line |
| `app/Notifications/SubscriptionRequestReceivedNotification.php` | Member confirmation |
| `app/Notifications/AdminNewSubscriptionRequestNotification.php` | Admin alert with review link |
| `app/Notifications/SubscriptionStatusNotification.php` | Approved / rejected / cancelled / renewed |
| `app/Services/Subscriptions/SubscriptionNotifier.php` | Sends emails; logs a warning on failure |
| `tests/Feature/SubscriptionNotificationTest.php` | Feature tests |

## 4. Files modified

`app/Services/Subscriptions/SubscriptionService.php`: `request`, `activate`, `reject`, `cancel` and `renew` now call the notifier after `DB::transaction(...)` returns. Validation and business rules are unchanged. Line endings were normalized from CRLF to LF by Pint, so the git diff may show extra lines.

## 5. Behavior

| Event | Recipient | Trigger |
|---|---|---|
| Request submitted | Member, plus all active administrators | After `request()` commits |
| Approved | Member | After `activate()` commits |
| Rejected | Member | After `reject()` commits |
| Cancelled | Member | After `cancel()` commits |
| Renewed | Member | After `renew()` commits |

Rules:
- No email is sent when an operation fails validation or rolls back.
- A mail failure is caught and logged; the subscription operation still succeeds.
- `admin_note` is never included in member emails.
- No payment data is stored or claimed in any email.

## 6. Tests added

1. Request notifies the member and every active administrator (inactive admins and other members excluded).
2. A failed request sends nothing.
3. Approve, renew, cancel and reject notify only the member.
4. An invalid transition sends nothing.
5. A mail failure does not interrupt the subscription operation.
6. Emails render expected content and omit private admin notes.

## 7. Caveats

- With `MAIL_MAILER=log`, emails are only written to `storage/logs`; real delivery is untested until SMTP is configured.
- When a member cancels their own pending request, they receive a "cancelled" email but administrators receive no alert (not requested).
- New files are untracked in git; nothing was committed.

## 8. Not done (Phase 3, pending approval)

- `subscription_notifications` table (`subscription_id`, `notification_type`, `expiry_date`, `sent_at`, unique constraint)
- 7/3/1-day reminder command and scheduler entry
- Expired notification and safe handling of the `expireOverdueUsing()` bulk update
- `reddit_ideas` backup before running the migration
