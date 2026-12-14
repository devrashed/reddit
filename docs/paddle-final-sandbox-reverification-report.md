# Paddle Phase 4C — Final Sandbox Configuration Re-verification: Report

Date: 2026-12-12 · Branch: `remaintask` · Environment: Paddle Sandbox only · Mode: strict read-only.
No secret value appears here. `.env`, application config, source and tests were not modified. No migration, seeder, scheduler, payment, transaction, POST request, email, database write, commit or push was performed. The only network calls were read-only GETs to the Paddle Sandbox API and to the public domain.

## 1. Final decision: B. NOT READY — CONFIGURATION FIX REQUIRED

Blockers: (1) Starter price in Paddle is $39.00 but the local package is $29.00; (2) the Paddle webhook destination URL has no `/webhooks/paddle` path; (3) only 4 of the 11 required webhook events are subscribed; (4) the uploaded server appears to run older code than this branch. Secondary: local `APP_URL` is still localhost and `SESSION_SECURE_COOKIE` is unset.

## 2. Environment inspected

| Environment | How inspected | Limits |
|---|---|---|
| Local `.env` / Laravel | status-only scripts, `SELECT` queries, test suite | `.env` saved 15:42; no cached config |
| Uploaded server `https://uniquebizidea.com` | public GET requests only | Its `.env`, code version and database were not accessible; its configuration is unknown |
| Paddle Sandbox | read-only API GETs (prices, products, notification settings) using the configured key | Live never accessed |

## 3. Credential status (local `.env`, booleans only)

- `PADDLE_ENV` = sandbox: yes.
- API key, client token, webhook secret, Starter product, Starter price, Lifetime product, Lifetime price: all configured (7/7).
- Prefixes: client token `test_`, products `pro_`, prices `pri_`: all correct.
- Starter/Lifetime price IDs distinct: yes. Product IDs distinct: yes.
- Live values set: none. Sandbox values duplicated into live: no.
- Local `.env` webhook secret matches the Paddle destination's secret: **yes** (compared in memory, nothing printed).

## 4. HTTPS verification

Local (not the server): `APP_URL` is `http://localhost…` with a port; `SESSION_SECURE_COOKIE` unset (`session.secure` null); CLI `route()`/`asset()` produce http. `TRUSTED_PROXIES` is set to specific loopback addresses (no wildcard). Automated tests for the trusted-proxy path pass.

Server (observed from outside): valid TLS certificate; `http://` redirects (301) to `https://`; `/up` and `/register` return 200; no `http://` src/href/action found on `/register`. Response header `Server: hcdn` indicates a CDN/reverse proxy in front of the origin. Loopback-only `TRUSTED_PROXIES` would not trust such a proxy, so how the origin detects HTTPS must be confirmed on the server. The server's `APP_URL`, `SESSION_SECURE_COOKIE` and trusted-proxy settings are **NOT VERIFIED**.

## 5. Product and price verification (read-only Paddle calls)

| | Starter | Lifetime |
|---|---|---|
| Price belongs to configured product | yes | yes |
| Product status / price status | active / active | active / active |
| Currency | USD | USD |
| Amount in Paddle | **$39.00 (3900)** | $99.00 (9900) |
| Amount expected (local DB) | $29.00 (2900) | $99.00 (9900) |
| Amount match | **NO** | yes |
| Billing cycle | 1 month | none |
| Trial period | none | none |
| Quantity min/max | 1 / 999999 | 1 / 999999 |
| Local billing type | monthly | one_time |

`PaddleCatalogVerifier` requires the amount to equal the local package price in cents, so checkout for Starter would be refused. Everything else matches.

## 6. Webhook verification

Independently verified (Paddle API read):
- One destination: active, type URL.
- URL: `https://uniquebizidea.com` — **no `/webhooks/paddle` path**; deliveries would go to the homepage.
- Subscribed events (4): `transaction.completed`, `subscription.created`, `subscription.updated`, `subscription.canceled`.
- **Missing (7):** `subscription.activated`, `subscription.trialing`, `subscription.past_due`, `subscription.paused`, `subscription.resumed`, `adjustment.created`, `adjustment.updated`. Without the adjustment events refunds would never be processed.
- Secret matches `.env` (see §3).

Server code evidence (GET only):
- `GET /webhooks/paddle` → 404 (a deployed POST-only Laravel route would answer 405).
- `GET /account/checkout/continue` → 404 (a deployed auth route would redirect to login).
- Deployed `public/js/paddle-checkout.js` differs from the local file (different hash; local has the auto-start code).
- Conclusion (inference, not proof): the server runs older code than this branch.

Owner-reported evidence was superseded by the API read for the destination URL and events.

## 7. Database and migration status (local database only)

- 0 pending migrations (51 ran).
- Packages: Starter $29.00 monthly (30 days), Lifetime $99.00 one-time; both active.
- `subscription_package_prices`, `subscription_checkouts`, `paddle_webhook_events`, `billing_customers`: 0 rows.
- 1 existing manual subscription and 2 users, untouched; 0 subscription payments.
- Routes exist locally: `POST webhooks/paddle` and `GET account/checkout/continue`. Scheduled tasks registered: `paddle:process-webhooks` (every minute), `paddle:cleanup-checkouts` (hourly at :20).
- The server's database and migration state are **NOT VERIFIED**.

## 8. Scheduler readiness

Not started; no cron job created. Nothing currently schedules anything.
- Shared hosting: one cron job every minute: `* * * * * cd <path-to-project-root> && <php-binary> artisan schedule:run >> /dev/null 2>&1` (project path and PHP binary are placeholders; the host's real values are unknown).
- Local: `php artisan schedule:work` in a separate terminal, kept open.

## 9. Automated test results

Full suite: **867 tests, 4,999 assertions, OK**. No source or test changed. PHPUnit passing does not prove the server or the Paddle flow works.

## 10. Remaining blockers

1. Paddle Sandbox: correct the Starter price to $29.00 (edit it, or create a new $29/month price and put the new `pri_…` ID in `.env`). Changing the local package to $39 would contradict the agreed plan.
2. Paddle Sandbox: set the webhook destination URL to `https://uniquebizidea.com/webhooks/paddle`.
3. Paddle Sandbox: subscribe the 7 missing events.
4. Deploy this branch's code to the server (separate step: database backup first; run the migration there only after approval).
5. Server `.env`: `APP_URL=https://uniquebizidea.com`, `SESSION_SECURE_COOKIE=true`, the Paddle values, a trusted-proxy setting that fits the CDN, and the mail setting.
6. Add the scheduler cron job on the server.
7. Seed the price mappings (`php artisan db:seed --class=PaddlePackagePriceSeeder`) in whichever environment is used for testing.
8. If testing locally instead of on the server: local `APP_URL` is still localhost and `SESSION_SECURE_COOKIE` is unset.

## 11. Exact next recommended action

Do blockers 1–3 in the Paddle Sandbox dashboard, then re-run only the read-only API checks (a minute of work, no other change needed). After that, decide between deploying to the server (own backup + approval step) or testing locally through a tunnel.

Work stopped here. The seeder, scheduler, payment, migration and E2E tests were not run.
