# Paddle Phase 4C — Final Sandbox Configuration Verification: Report

Date: 2026-12-12 · Branch: `remaintask` · Environment: Paddle Sandbox only · Mode: strict read-only.
No secret value appears here. `.env` was not modified. No migration, seeder, transaction, payment, email, database write, commit or push was performed. No Paddle API call was made (no API key is configured).

**Final decision: B. NOT READY — CONFIGURATION FIX REQUIRED.**
The local configuration is unchanged since the previous setup step: none of the owner's Paddle credentials, tunnel or HTTPS settings have reached the local environment.

## 1. How the check was done

A status-only script (configured/empty booleans, prefix checks, `SELECT` queries only) plus process and tool inspection. No cached config exists (`bootstrap/cache/config.php` absent), so results reflect `.env` as saved on disk. `.env` was last saved at 15:21; the check ran at 15:36. Unsaved editor changes or later edits would not be seen; re-run after saving.

## 2. Results

| # | Check | Result | Evidence |
|---|---|---|---|
| 1 | All 8 Sandbox values present | **FAIL** | 0 of 7 values set (API key, client token, webhook secret, 2 product IDs, 2 price IDs); only `PADDLE_ENV` is set. |
| 2 | `PADDLE_ENV=sandbox` | **PASS** | Resolved config = sandbox. |
| 3 | `PADDLE_LIVE_*` empty | **PASS** | No live value set; no sandbox value duplicated into live. |
| 4 | `APP_URL` = current HTTPS tunnel host | **FAIL** | Scheme `http`, host localhost, port present. |
| 5 | `TRUSTED_PROXIES`, `SESSION_SECURE_COOKIE` | **PARTIAL** | `TRUSTED_PROXIES` set to specific loopback addresses (not wildcard). `SESSION_SECURE_COOKIE` unset (`session.secure` = NULL). |
| 6 | HTTPS URL/asset generation via the tunnel | **FAIL / not testable** | CLI `route()` and `asset()` follow `APP_URL` and yield http; no tunnel exists. Automated tests for the trusted-proxy path pass (867 tests / 4,999 assertions at the last full run). |
| 7 | `MAIL_MAILER=log` | **PASS** | Resolved config = log. |
| 8 | Distinct Starter/Lifetime price IDs | **NOT VERIFIABLE** | Both empty. |
| 9 | Starter USD 29 / month | **PASS (local only)** | DB: 29.00, monthly, 30 days, active. Paddle side not checked. |
| 10 | Lifetime USD 99 one-time | **PASS (local only)** | DB: 99.00, one_time, active. Paddle side not checked. |
| 11 | Remote products/prices (status, currency, amount, interval) | **NOT VERIFIED** | No API key, so no read-only call was possible. |
| 12 | Webhook destination URL and 11 events | **NOT VERIFIED** | No dashboard evidence; owner-reported only. |
| 13 | Scheduler | **Available, NOT running** | `paddle:process-webhooks` (every minute) and `paddle:cleanup-checkouts` (hourly :20) registered; `schedule:work` exists; no scheduler process running. |
| 14 | Migrations and records | **PASS** | 0 pending (51 ran). `subscription_package_prices`, `subscription_checkouts`, `paddle_webhook_events`, `billing_customers` = 0 rows; `subscriptions` 1 (earlier manual), `subscription_payments` 0, `users` 2. |
| 15 | Still Sandbox | **PASS** | Environment sandbox, live unset, checkout code refuses any non-sandbox environment. |

## 3. Other findings

- No tunnel tool installed (`ngrok`, `cloudflared` not found) and no tunnel process running.
- `php artisan serve` is still running on `127.0.0.1:8000` alongside Apache (vhost `*:8000`, DocumentRoot `public`), so `localhost:8000` probably reaches artisan serve rather than Apache.
- Running the price seeder now would write 0 rows (blank IDs are skipped).

## 4. Why B and not C

C applies when the local configuration is complete and only Paddle-side evidence is missing. Here the local configuration itself is incomplete (checks 1, 4, 5, 6), so the decision is B. Checks 11 and 12 are additionally unverified.

## 5. What is needed to reach A

1. Save the 7 sandbox values in `.env` (names: `PADDLE_SANDBOX_API_KEY`, `_CLIENT_TOKEN`, `_WEBHOOK_SECRET`, `_PRODUCT_STARTER`, `_PRICE_STARTER`, `_PRODUCT_LIFETIME`, `_PRICE_LIFETIME`) using the rotated webhook secret.
2. Stop `php artisan serve`.
3. Install ngrok and claim a static domain; start the tunnel to port 8000.
4. Provide the tunnel hostname so `APP_URL=https://<host>` and `SESSION_SECURE_COOKIE=true` can be set (with approval), then `php artisan config:clear`.
5. Run `php artisan schedule:work` in a separate terminal and keep it open.
6. Re-run this verification. With the API key present it can do the read-only product/price check (checks 8, 11).
7. For check 12, provide dashboard evidence (for example a screenshot of the webhook destination and its event list); otherwise it stays NOT VERIFIED.

Work stopped here. The seeder and payment tests were not run; Phase 4D was not started.
