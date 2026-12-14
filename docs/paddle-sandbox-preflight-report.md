# Paddle Phase 4C — Sandbox Setup Guide & Configuration Preflight: Work Report

Date: 2026-12-12 · Branch: `remaintask` · Mode: read-only inspection + documentation.
Evidence labels: **[CODE]** read in source · **[DB]** read-only query · **[TEST]** test evidence · **[N/V]** not verifiable here · **[REC]** recommendation.

## 1. What was done in this phase

Two read-only tasks, in order:

1. **Sandbox Setup Preparation & Configuration Guide** — inspected config, seeder, catalog verifier, webhook pipeline, scheduler, mail and URL handling; produced `docs/paddle-sandbox-setup-guide.md` (10 sections: config status, setup checklist, dashboard configuration, webhook events, tunnel, email, seeder safety, 12-test E2E plan, blockers/risks, decision). Decision: READY FOR MANUAL SANDBOX CONFIGURATION.
2. **Sandbox Configuration Preflight Verification** — strict read-only audit before the price seeder. Delivered in chat. Decision: **B. NOT READY — CONFIGURATION FIX REQUIRED**.

The only file created in this phase is the setup guide (and this report). No application source, tests, migrations or `.env` were modified. No migration, seeder, Paddle call, payment, email, commit or push was performed. No secret value was read or printed.

## 2. One correction made during the work

The first draft of the seeder section of the setup guide described the seeder behaviour before I had re-read it. I then read `PaddlePackagePriceSeeder` and `DatabaseSeeder` and corrected the guide: blank IDs are skipped (0 rows today), writes are `updateOrCreate`, and `DatabaseSeeder` calls the seeder (so a bare `db:seed` must not be used).

## 3. Findings

### 3.1 Configuration status [CODE]
- `PADDLE_ENV` not set in `.env`; resolves to `sandbox`.
- Sandbox API key, client token, webhook secret, and the 4 product/price IDs: **all missing**.
- `PADDLE_LIVE_*`: all unset (correct).
- `APP_URL`: configured, scheme `http`, host localhost. `APP_ENV=local`, `APP_DEBUG=true`.

### 3.2 Webhook behaviour [CODE]
- Route: `POST /webhooks/paddle`, outside the web group, signature-only, 5 s tolerance.
- Handled events: `transaction.completed`; `subscription.created/activated/updated/trialing/past_due/paused/resumed/canceled`; `adjustment.created/updated`. Everything else is stored and ignored.
- Failed or cancelled card payments produce no handled event; the checkout stays `created` until timed out.
- `paddle:process-webhooks` runs every minute; the scheduler must be running for retries.

### 3.3 Price mapping logic [CODE]
- DB enforces unique `(provider, environment, price_id)`, so Starter and Lifetime need distinct **price** IDs.
- No DB constraint on `product_id` or on `(package, environment)`; distinct products are a recommendation, not enforced. [REC]
- Seeder is not transactional: duplicate price IDs would leave a partial mapping (derived from code, not executed).
- `packagePrice()` requires exactly one active mapping per package/environment (fail-closed).
- `PaddleCatalogVerifier` checks, before each transaction: price↔product consistency, both active, USD, amount equals the local price in cents, quantity 1 allowed, Starter = 1-month cycle, Lifetime = no cycle.
- Checkout and webhook secret are restricted to sandbox (`assertSandbox`).

### 3.4 Database [DB]
- Starter (id 1, $29.00, monthly, 30 days) and Lifetime (id 2, $99.00, one-time): both active.
- `subscription_package_prices`, `subscription_checkouts`, `paddle_webhook_events`, `billing_customers`: 0 rows each.
- Migrations: 0 pending (51 ran; earlier notes said 50 — this run counted directly).

### 3.5 HTTPS readiness [CODE]
- `bootstrap/app.php` has no `trustProxies`; no `forceScheme`/`forceRootUrl` anywhere in providers; no `TRUSTED_PROXIES`/`ASSET_URL`; `SESSION_SECURE_COOKIE` unset.
- Behind a TLS-terminating tunnel, Laravel will see http: signed verification links may fail signature validation, `asset()` URLs (including `js/paddle-checkout.js`) may be http (mixed content), redirects may go to http. Not changed; needs approval.

### 3.6 Email [CODE]
`MAIL_MAILER=log` is sufficient for E2E; link in `storage/logs/laravel-<date>.log` (may be quoted-printable); open on the same host it was generated for. Current SMTP deliverability is [N/V].

## 4. Not verified
- Paddle dashboard steps (API key scopes, default payment link requirement) — from documentation knowledge, not checked against Paddle here.
- Actual SMTP delivery.
- E2E expected states are derived from code reading; no E2E was run.

## 5. Blockers before seeding
1. Fill the 8 sandbox values (API key, client token, webhook secret, 2 product IDs, 2 price IDs) after creating the products/prices in the Paddle Sandbox dashboard.
2. Public https tunnel and `APP_URL` set to it.
3. Approved HTTPS handling change (trusted proxies or `forceScheme('https')`).
4. Scheduler running.
5. Then: `php artisan db:seed --class=PaddlePackagePriceSeeder` (not executed; never a bare `db:seed`).

## 6. Final status
**B. NOT READY — CONFIGURATION FIX REQUIRED.** Code and documentation are consistent; the blockers are manual configuration and one pending approval (HTTPS handling). Work stopped here; Phase 4D not started.
