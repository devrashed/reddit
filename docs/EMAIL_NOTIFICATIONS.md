# Subscription Email Notifications

## Emails sent

| Event | Recipient |
|---|---|
| Subscription request received | Member (confirmation) |
| New subscription request | Every active administrator (`usertype = Administrator`, `is_active = 1`) |
| Approved / rejected / cancelled / renewed | Member |
| Expiry reminder (7, 3 and 1 day before expiry) | Member |
| Subscription expired | Member |

Deactivated members receive none of the member emails. Their subscription status and expiry dates are not changed
by deactivation. Emails are sent synchronously (no queue worker) and never interrupt a subscription operation.

## Production email configuration

Local development keeps `MAIL_MAILER=log`: emails are only written to `storage/logs/laravel-*.log`. For production set
these in the server's `.env` (never commit real values):

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example

MAIL_MAILER=smtp
MAIL_HOST=smtp.your-provider.example
MAIL_PORT=587
MAIL_SCHEME=null
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS="no-reply@your-domain.example"
MAIL_FROM_NAME="Opportunity Radar"

ADMIN_EMAIL=support@your-domain.example
```

- `APP_URL` must be the public HTTPS URL: every email link (dashboard, billing, admin review) is built from it.
- `ADMIN_EMAIL` appears in the emails as the contact address.
- `MAIL_FROM_ADDRESS` must be an address your provider allows you to send from (set up SPF/DKIM for the domain).
- Port 587 uses STARTTLS (`MAIL_SCHEME=null`); for implicit TLS on port 465 use `MAIL_SCHEME=smtps`.
- After changing `.env` on the server run `php artisan config:clear` (or `php artisan config:cache`).

## Production deployment checklist

1. Back up the database, then `php artisan migrate --force`.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, the real `APP_URL`, `ADMIN_EMAIL` and the SMTP values above.
3. `php artisan config:cache` (and `route:cache` if you use it).
4. Add the cron entry (every minute) with the PHP binary that matches the app:
   `* * * * * cd /path-to-app && php artisan schedule:run >> /dev/null 2>&1`
5. `php artisan schedule:list` shows `subscriptions:expire-overdue` and `subscriptions:send-expiry-reminders`.
6. Make sure `storage/` and `bootstrap/cache/` are writable and logs rotate (`LOG_STACK=daily`, `LOG_DAILY_DAYS`).
7. Run the manual smoke test below.
8. Watch `storage/logs` for `Subscription notification failed.`, `Subscription notification claim failed.` and
   `No active administrator available` after launch.

## Manual email smoke test

The automated tests fake notifications, so a real transport is only checked manually, once, before launch:

1. Create a member and an administrator, set the real SMTP values, `php artisan config:clear`.
2. As the member, request a package: the member gets "received" and the administrator gets the alert.
3. As the administrator, activate, then renew, then cancel (and reject on a second request): check each email,
   the links open the production site, and no admin note appears in member emails.
4. Make a test subscription expire in about two days (admin tinker or edit `expires_at` on a throwaway record) and run
   `php artisan subscriptions:send-expiry-reminders`: the email must say "about 2 days" with the exact expiry date.
5. Set a throwaway subscription's `expires_at` in the past and run `php artisan subscriptions:expire-overdue`:
   the member gets one "expired" email; running it again sends nothing.

## How duplicates and failures are handled

- `subscription_notifications` has a unique key on (subscription, type, expiry date). A process claims the key before
  sending, so concurrent or repeated runs cannot double-send, and a renewal (new expiry date) starts a new cycle.
- If delivery fails, the claim is released and the next hourly run retries. Nothing is recorded as sent on failure.
- A claim that is never marked sent for 15 minutes (crashed process) is treated as abandoned and re-claimed by
  exactly one process (atomic compare-and-swap). Marking sent or releasing a claim only affects claims still owned by
  that process (`claim_token`), so a slow old process cannot touch a claim another process took over.
- Failures are logged with the subscription id, notification type, exception class and a sanitized message (email
  addresses, credentials in URLs and `password=`/`token=`-style values are removed).

## Known limitations

- Delivery is at-most-once per claim with stale recovery, not exactly-once. If a process sends the email and then
  dies before marking it sent, the claim goes stale after 15 minutes and the email is sent once more. A process that
  stays alive for more than 15 minutes between claiming and marking sent could also be duplicated. Normal SMTP
  timeouts are far shorter.
- Emails are sent inside the web request for request/approve/reject/cancel/renew. A slow SMTP server slows those
  pages; move to queued notifications (and a worker) if that becomes a problem.
- Expired emails are not sent retroactively for subscriptions that were already expired before this feature.
- Deactivated members who are expired while deactivated never receive the expired email, even if reactivated later.
- Reminders run hourly, so a reminder may be sent at any hour of the day.
- Renewing twice extends access twice and sends two emails (each accurate); there is no double-click guard.
