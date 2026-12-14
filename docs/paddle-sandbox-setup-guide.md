# Paddle Phase 4C — Sandbox Setup Preparation & Configuration Guide

Date: 2026-12-12 · Branch: `remaintask` · Scope: read-only inspection + documentation only.
Nothing was configured, seeded, migrated, paid, sent or committed. No secret value was read or printed (env names/status only).

Evidence labels: **[CODE]** read in source · **[DB]** read-only DB query · **[TEST]** automated test evidence · **[N/V]** not verifiable from here (needs Paddle dashboard / network / mail server) · **[REC]** recommendation.

---

## 1. Current configuration status

| Variable | Purpose | Status |
|---|---|---|
| `PADDLE_ENV` | `sandbox` (default) or `live`. Keep `sandbox`. | MISSING (default `sandbox` applies) [CODE] |
| `PADDLE_PROCESS_AFTER_RESPONSE` | Process webhook right after the 200 response (default true). | MISSING (default true) [CODE] |
| `PADDLE_SANDBOX_API_KEY` | Server-side API key (customers, transactions, catalog check). | MISSING |
| `PADDLE_SANDBOX_CLIENT_TOKEN` | Paddle.js client-side token (`test_…`). | MISSING |
| `PADDLE_SANDBOX_WEBHOOK_SECRET` | Notification destination secret key; signature verification. | MISSING |
| `PADDLE_SANDBOX_PRODUCT_STARTER` / `_LIFETIME` | `pro_…` ids (seeder input). | MISSING |
| `PADDLE_SANDBOX_PRICE_STARTER` / `_LIFETIME` | `pri_…` ids (seeder input). | MISSING |
| `PADDLE_LIVE_*` (8 vars) | Live environment. Must stay empty during sandbox work. | MISSING (correct) |
| `APP_URL` | Base for generated/signed URLs. | CONFIGURED = `http://localhost:8000` [CODE] |
| `AUTH_EMAIL_VERIFICATION` | Workspace-wide verification flag. | CONFIGURED = true |
| `MAIL_MAILER` | Mail transport. | CONFIGURED = `smtp` (deliverability [N/V]) |
| `LOG_CHANNEL` / `LOG_STACK` | Where `log` mailer writes. | `stack` / `daily` |
| `SESSION_DRIVER` / `SESSION_DOMAIN` | Session. | `database` / `null` |

[DB] `subscription_package_prices` = 0 rows; `subscription_checkouts` = 0 rows; packages `starter` (id 1, $29.00, monthly, 30 days) and `lifetime` (id 2, $99.00, one_time) both active; 0 pending migrations.
[CODE] Config resolves `ids` from env only for the seeder; runtime resolves prices from `subscription_package_prices` (fail-closed if missing). `PaddleCatalogVerifier` additionally checks the remote catalog before a transaction is created.

## 2. Exact Sandbox setup checklist (manual, future — not performed)

1. Create/sign in to a **Paddle Sandbox** account (sandbox-vendors.paddle.com). Never use live credentials.
2. Create product **Starter** and its price: USD **29.00**, recurring, every **1 month**, no trial, tax mode as you prefer. Copy `pro_…` and `pri_…`.
3. Create product **Lifetime** and its price: USD **99.00**, **one-time** (no billing cycle). Copy `pro_…` and `pri_…`.
4. Confirm both products and both prices show status **Active**.
5. Create a server-side **API key** (Developer Tools → Authentication). Minimum scopes: customers read/write, transactions read/write, products & prices read. [REC]
6. Create a **client-side token** (same page). Sandbox tokens begin `test_`.
7. Set a **Default payment link** (Checkout → Checkout settings) to your tunnel HTTPS URL — Paddle requires it for transaction `checkout.url`. [N/V]
8. Start the HTTPS tunnel (§5); note the public host.
9. Create a **Notification destination** (Developer Tools → Notifications): URL `https://<public-host>/webhooks/paddle`, type webhook, events per §4. Copy its **secret key**.
10. Put the values into `.env` (you, manually): `PADDLE_ENV=sandbox`, the 3 credentials, the 4 product/price ids, `APP_URL=https://<public-host>`.
11. `php artisan config:clear` (config cache, if any), restart `php artisan serve`/Apache.
12. Seed price mappings (§7).
13. Ensure the scheduler is running (`php artisan schedule:work`) — needed for `paddle:process-webhooks` retries. [CODE]
14. Verify mail path (§6).
15. Run the E2E plan (§8).

## 3. Required dashboard configuration

| Item | Starter | Lifetime |
|---|---|---|
| Product name | Starter | Lifetime |
| Price | USD 29.00 | USD 99.00 |
| Billing | Recurring, every 1 month | One-time (no billing cycle) |
| Trial | None | None |
| ID to record | `pro_` + `pri_` | `pro_` + `pri_` |

Rules enforced by code [CODE]: amount/currency/interval of the Paddle price must match the local package or checkout creation fails closed; discounts must be 0 (do **not** use discount codes in E2E); quantity 1; custom_data carries our checkout/user ids.
Confirm active: product and price status **Active**, not archived, in the **Sandbox** (not live) account. Test cards: use Paddle's published sandbox test card numbers.

## 4. Webhook event verification (from code, not assumed)

Endpoint: `POST /webhooks/paddle`, outside the web group (no CSRF/session), signature-only auth, 5-second timestamp tolerance [CODE].

Events the processor acts on [CODE `PaddleWebhookProcessor::process`]:

| Event | Handler | Effect |
|---|---|---|
| `transaction.completed` | PaddleTransactionEventHandler | Only event that marks a checkout **paid**; validates amount/currency/price/customer; then `activateIfReady`. |
| `subscription.created` `.activated` `.updated` `.trialing` `.past_due` `.paused` `.resumed` `.canceled` | PaddleLifecycleEventHandler | Lifecycle sync; deferred if email not yet verified. |
| `adjustment.created` / `adjustment.updated` | PaddleLifecycleEventHandler | Refund/credit handling. |
| anything else (e.g. `transaction.created`, `transaction.paid`, `transaction.payment_failed`, `transaction.canceled`) | — | Stored, marked **ignored**. |

**Subscribe the destination to exactly:** `transaction.completed`, `subscription.created`, `subscription.activated`, `subscription.updated`, `subscription.trialing`, `subscription.past_due`, `subscription.paused`, `subscription.resumed`, `subscription.canceled`, `adjustment.created`, `adjustment.updated`.
Subscribing to more is harmless (ignored) but unnecessary. **Finding:** failed/cancelled card payments produce no handled event — the checkout simply stays `created`/`processing` until the TTL cleanup; that is by design [CODE].

## 5. HTTPS tunnel instructions (documentation only)

1. Run the app locally (`php artisan serve` on 8000, or XAMPP vhost).
2. Start a tunnel to that port (ngrok / Cloudflare Tunnel / similar). Use a **stable** hostname if possible (free ngrok hosts change on restart, which invalidates the webhook destination and the default payment link).
3. Set `APP_URL=https://<public-host>` and **browse the app only via that host** — session cookies, signed verification links and the Paddle checkout origin must share one host.
4. Webhook destination = `https://<public-host>/webhooks/paddle`.
5. Verify the system clock is accurate (NTP); the signature tolerance is 5 s. [CODE]
6. **Risk [CODE]:** `bootstrap/app.php` has no `trustProxies` and the app does not force HTTPS. Behind a tunnel TLS terminates at the proxy, so Laravel may generate `http://` URLs (assets, signed links, redirects) → mixed content / signature mismatch. [REC] Before E2E, ask for approval to either configure trusted proxies (`$middleware->trustProxies(at: '*')` for local only) or `URL::forceScheme('https')` gated on `APP_URL`. Not changed in this phase.
7. Dev server note: `artisan serve` handles one request at a time; webhook + page requests can queue. XAMPP/Apache avoids this. [REC]

## 6. Email setup

- `MAIL_MAILER=log` **is sufficient** for E2E: the verification mail is written to `storage/logs/laravel-<date>.log` (daily). [CODE]
- Extract the link: search the log for `verify-email`; the body may be **quoted-printable encoded** (`=3D`, soft line breaks `=\n`) — decode before opening. [CODE/REC]
- Link is a Laravel **signed URL** generated from `APP_URL`/request host; the signature covers the host, so open it with the **same host** it was generated for (the tunnel host). Changing `APP_URL` after generating invalidates old links; request a new one from the verify-email page. [CODE]
- Registration tolerates mail failure (user still created, redirected to checkout/billing). [TEST]
- Real SMTP needs: `MAIL_HOST/PORT/USERNAME/PASSWORD/ENCRYPTION`, `MAIL_FROM_ADDRESS`, an inbox you control (Mailtrap/Mailpit recommended). Current SMTP deliverability is **[N/V]**. [REC] For E2E use `MAIL_MAILER=log` to remove the variable.

## 7. Seeder safety review

`Database\Seeders\PaddlePackagePriceSeeder` [CODE]:
- For each environment (`sandbox`, `live`) it reads the configured product/price ids and **skips** any package whose product id or price id is empty or whose package slug does not exist. With today's empty env it would write **0 rows**; sandbox can be seeded while live stays empty.
- Writes use `updateOrCreate` keyed on (package, provider `paddle`, environment). No delete, no truncate. Idempotent; re-running overwrites that package/environment's mapping with the current env values (so wrong ids in `.env` would replace a correct mapping).
- It fills `billing_type` from the package, currency `USD`, `is_active` true. It does **not** call Paddle and does not check that the ids exist remotely (`PaddleCatalogVerifier` does that at checkout time).
- Unique key `(provider, environment, price_id)` stops one price id being mapped to two packages. [CODE]
- **`DatabaseSeeder` calls it** (line 18) together with other seeders. [REC] Never run a bare `php artisan db:seed` for this step; use `--class` so other seeders are not re-run against the working database.
- Tests cover seeding both environments, resolving per environment, and fail-closed on a missing mapping. [TEST]

Exact future command (**not executed**), after the 4 ids are in `.env` and config cache cleared:

```
php artisan db:seed --class=PaddlePackagePriceSeeder
```

Post-check (read-only): `subscription_package_prices` should contain rows for `sandbox` (and `live` only if live ids were set — leave them empty).

## 8. Full Sandbox E2E plan (12 tests)

Prerequisites: §2 complete, tunnel up, scheduler running, fresh member email per test.

| # | Test | Steps | Expected DB state | Expected app behaviour |
|---|---|---|---|---|
| 1 | Package selection | Open pricing, click Starter CTA | none | `/register?plan=starter`, plan shown from DB; unknown/inactive slug ignored |
| 2 | Registration | Submit form | `users` +1, `email_verified_at` NULL, `is_active`=1; no subscription | Auto-login, redirect to `checkout.continue`; verification mail logged |
| 3 | Checkout creation | Continue page auto-starts | `subscription_checkouts` +1 `created`, provider txn id, customer in `billing_customers` | Paddle overlay opens with server-side price; amount $29.00 |
| 4 | Successful payment | Pay with sandbox test card | still `created` until webhook | Result page shows "verifying/finalising" |
| 5 | Verified webhook | Observe | `paddle_webhook_events` row `transaction.completed`, signature OK → `processed` | HTTP 200; bad signature would be 4xx and not stored as valid |
| 6 | Server-side verification | automatic | checkout → `paid`, `payment_details` JSON populated (amount, currency, price id, customer) | Mismatch would give `needs_review` |
| 7 | Email verification | Open logged link (same host) | `users.email_verified_at` set | Redirect; billing shows finalising → active |
| 8 | Activation | Webhook/scheduler/verify triggers `activateIfReady` | `subscriptions` +1 active, `subscription_payments` +1, checkout `completed`/linked (unique subscription_id) | Idempotent on repeat |
| 9 | Paid access | Visit member area | — | Access granted; before verification → redirected to Billing |
| 10 | Cancelled & failed payments | Close overlay / use a declining test card | checkout stays `created`; no subscription/payment | Billing offers Resume/retry; nothing activated; expires via TTL (30 min) |
| 11 | Duplicate webhook | Replay same event from dashboard | no new event row (unique event id) or `duplicate`; no second subscription/payment | Safe no-op |
| 12 | Refund / adjustment | Refund in dashboard | `adjustment.*` event processed; payment/subscription reflect refund per lifecycle handler | Access revoked/flagged per handler rules |

Also check: Starter subscription events (`subscription.created/activated`) arriving **before** email verification are deferred; unresolved after ~22 h escalate to `needs_review` [CODE].

## 9. Blockers and risks

Blockers (configuration, not code):
1. All Paddle sandbox credentials and ids missing.
2. `subscription_package_prices` empty (needs seeder after ids).
3. No public HTTPS URL / webhook destination.
4. Mail delivery unverified (switch to `log` for E2E).

Risks:
- No trusted-proxy / scheme forcing → http URLs behind tunnel (§5). Needs approved config change.
- 5 s signature tolerance → clock skew rejects webhooks.
- Changing tunnel host breaks destination, default payment link, signed links.
- Scheduler not running → retries/activation after verification delayed up to never.
- Failed/cancelled payments emit no handled webhook (by design).
- Do not use discount codes; validator requires discount 0.
- `artisan serve` single-threaded.
- Keep `PADDLE_ENV=sandbox`; never put live keys in `.env` during E2E.

## 10. Final readiness decision

**READY FOR MANUAL SANDBOX CONFIGURATION.**
Code and documentation are consistent (858 tests / 0 failures at last run). Remaining items are manual dashboard/env/tunnel steps plus one recommended (unapproved, unmade) HTTPS-scheme configuration decision. Not ready for E2E until §2 steps 1–14 are done by you.

No Phase 4D work started. Stopped here.
