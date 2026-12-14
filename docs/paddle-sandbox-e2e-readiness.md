# Paddle Sandbox E2E Readiness

Date: 2026-12-12 · Branch: `remaintask` · Environment: Paddle **Sandbox only**.
No secret value appears in this document. Evidence labels: **[CODE]** source · **[TEST]** automated test · **[DB]** read-only query · **[N/V]** not verified · **[REC]** recommendation.

## 1. Environment configuration checklist

Fill these in `.env` yourself (never commit `.env`). Status at the time of writing, from a read-only check of the resolved config:

| Variable | Needed | Status now |
|---|---|---|
| `PADDLE_ENV` | `sandbox` | unset in `.env` → resolves to `sandbox` (OK) |
| `PADDLE_PROCESS_AFTER_RESPONSE` | optional (default true) | unset (default applies) |
| `PADDLE_SANDBOX_API_KEY` | yes | **missing** |
| `PADDLE_SANDBOX_CLIENT_TOKEN` | yes (`test_…`) | **missing** |
| `PADDLE_SANDBOX_WEBHOOK_SECRET` | yes | **missing** |
| `PADDLE_SANDBOX_PRODUCT_STARTER` / `PRICE_STARTER` | yes (`pro_…` / `pri_…`) | **missing** / **missing** |
| `PADDLE_SANDBOX_PRODUCT_LIFETIME` / `PRICE_LIFETIME` | yes | **missing** / **missing** |
| `PADDLE_LIVE_*` (all 8) | must stay empty | all unset (OK) |
| `APP_URL` | `https://<tunnel-host>` | configured but `http://localhost…` (needs change) |
| `TRUSTED_PROXIES` | `127.0.0.1,::1` while tunnelling | **unset** (new, see §4) |
| `SESSION_SECURE_COOKIE` | `true` while tunnelling | unset |
| `MAIL_MAILER` | `log` for E2E | `smtp` (change for E2E) |

Safe credential setup: paste values straight into `.env`; run `php artisan config:clear`; verify with a status-only check (configured/missing), never `config:show paddle` or `env` dumps in shared terminals/logs.

## 2. Product / price validation

Local package requirements [DB]: Starter = USD 29.00, monthly (30 days); Lifetime = USD 99.00, one-time.
Required in the Paddle Sandbox dashboard: Starter price recurring every 1 month, no trial; Lifetime price one-time, no billing cycle, no trial; both products and prices Active.

What the code enforces before every transaction [CODE/TEST]: `PaddleCatalogVerifier` (price↔product consistency, both active, USD, amount equals local price in cents, quantity 1 allowed, billing cycle matches package type); exactly one active mapping per package/environment; discounts must be 0; live environment is refused.
Database rule [CODE]: unique `(provider, environment, price_id)` → Starter and Lifetime must have **distinct price IDs**. Product IDs are not constrained; use two separate products. [REC]

**Remote catalog verification: NOT VERIFIED** — no sandbox API key is configured locally, so nothing could be checked against Paddle. After the `.env` is filled and the seeder is run, the first checkout creation performs this check; to check without paying, a future phase can call `PaddleCatalogVerifier::verify()` for each mapping (read-only GETs).

## 3. Database preflight (read-only) [DB]
- Packages: Starter id 1 and Lifetime id 2, both active, prices as above.
- `subscription_package_prices`, `subscription_checkouts`, `paddle_webhook_events`, `billing_customers`: 0 rows.
- Migrations: 0 pending (51 ran).
- Seeder (not run): `php artisan db:seed --class=PaddlePackagePriceSeeder` — blank IDs are skipped, `updateOrCreate` per (package, environment), not transactional. Never run a bare `db:seed` (`DatabaseSeeder` calls it).

## 4. HTTPS tunnel and trusted proxy

**Change made in this phase:** new `config/trustedproxy.php` (read by Laravel 12's global `TrustProxies` middleware, which was already active but had nothing configured).
- `TRUSTED_PROXIES` unset/empty → no proxy trusted; forwarded headers from clients are ignored (existing local HTTP behaviour and the safe production default).
- `TRUSTED_PROXIES=127.0.0.1,::1` → only a peer connecting from loopback (the local tunnel agent) may set forwarded scheme/host/port. Comma-separated IPs/CIDRs.
- `*` / `**` is accepted for local use but **ignored (treated as unset) when `APP_ENV=production`**.
- Webhook signature verification is untouched.

Tunnel steps:
1. Start the app (see §7 on the server choice).
2. Start the tunnel to that port; prefer a stable hostname.
3. `.env`: `APP_URL=https://<tunnel-host>`, `TRUSTED_PROXIES=127.0.0.1,::1`, `SESSION_SECURE_COOKIE=true`; `php artisan config:clear`.
4. Browse **only** `https://<tunnel-host>`.
5. Paddle: webhook destination `https://<tunnel-host>/webhooks/paddle`; default payment link on the same host.

Behaviour verified by automated tests [TEST `TrustedProxyTest`]: default stays http/localhost; forwarded headers ignored when nothing is trusted and when the peer is not trusted; behind the trusted proxy `url()`, `asset()` (incl. `js/paddle-checkout.js`) and redirects use `https://<host>`; a verification link signed through the tunnel is rejected on plain http and accepted through the tunnel (and only verifies the email, creating no subscription); wildcard refused in production; webhook with a bad signature is still 403 and stores nothing.
Limitation [REC]: `X-Forwarded-Host` is honoured from a trusted proxy, so keep the trusted list to loopback only. How each tunnel product sets the forwarded headers was not verified here **[N/V]**; if generated links show the wrong host or scheme, check the tunnel's forwarded headers first.

## 5. Email verification [CODE/TEST]
- `MAIL_MAILER=log` is a built-in Laravel mailer (default in `config/mail.php`); the message goes to `storage/logs/laravel-<date>.log` (daily). Body may be quoted-printable (`=3D`, soft line breaks): decode before opening.
- The verification email is sent synchronously (nothing in the app implements `ShouldQueue`), so no queue worker is needed for it.
- Links are signed for scheme + host + path; they validate only on the host they were generated for [TEST].
- Email verification alone never creates a subscription; payment alone never grants access to an unverified user (`test_login_and_billing_never_activate_a_paid_but_unverified_customer`, `test_payment_first_then_email_verification_activates_exactly_once`, `test_email_verification_first_then_payment_activates`, `test_unverified_payer_keeps_a_paid_checkout_and_gets_no_subscription_payment_or_access`).
- No real email was sent in this phase. Real-SMTP deliverability: **[N/V]**.

## 6. Webhook configuration and readiness
Endpoint `POST /webhooks/paddle`, outside the web group, signature only [CODE].
Subscribe the destination to exactly: `transaction.completed`, `subscription.created`, `subscription.activated`, `subscription.updated`, `subscription.trialing`, `subscription.past_due`, `subscription.paused`, `subscription.resumed`, `subscription.canceled`, `adjustment.created`, `adjustment.updated`.

Verified by existing tests [TEST]: tolerance enforced and missing secret/invalid tolerance fails closed; bad signature → 403; duplicate delivery acknowledged without a second record and unique index resolves concurrent duplicates; duplicate events never double-activate; deferred lifecycle events before email verification; refund before activation blocks activation; approved full refund revokes access; adjustment for unknown transaction waits then escalates; Lifetime purchase is one-time and needs no subscription events.
Responses [CODE/TEST]: 200 accepted (duplicates acknowledged), 403 for a bad signature, 503 when not configured, 500 when the event could not be stored (Paddle then retries); other rejections use the status carried by the rejection. Failed/cancelled card payments produce no handled event (checkout expires after the 30-minute TTL).
Real Paddle-originated delivery: **[N/V]** until the E2E phase.

## 7. Scheduler and runtime
- `php artisan schedule:work` (keep running): runs `paddle:process-webhooks` every minute (retries 1/5/15/60/180/360/720 min, 8 attempts, stale claim 10 min) and `paddle:cleanup-checkouts` hourly at :20.
- With `PADDLE_PROCESS_AFTER_RESPONSE=true` events are processed right after the response; the scheduler is the safety net.
- Queue: default `database`, but nothing in the Paddle flow is queued, so no worker is required. Sessions: `database`.
- `php artisan serve` is single-process; the PHP multi-worker option (`PHP_CLI_SERVER_WORKERS`) is not available on Windows. A browser request and a webhook arriving together can queue behind each other. [REC] Serve through XAMPP Apache (vhost) for E2E.

## 8. Sandbox E2E prerequisites (all must be true)
1. 8 sandbox values in `.env`, live empty; `APP_URL` https tunnel host; `TRUSTED_PROXIES` set.
2. Webhook destination + default payment link point at the tunnel host.
3. Seeder run once with `--class` (next phase) and mapping rows verified.
4. Scheduler running; Apache serving; `MAIL_MAILER=log`.
5. Accurate system clock (5 s signature tolerance).
6. No discount codes in tests.

## 9. Known limitations / troubleshooting
- Links http instead of https → `TRUSTED_PROXIES` unset or tunnel not on loopback; check `APP_URL`.
- Verification link 403 → opened on a different host/scheme than generated; resend and use the tunnel host.
- Webhook 403 → wrong destination secret or clock skew; 503 → secret not configured.
- Checkout fails with "package could not be verified" → ID mismatch, inactive item, wrong amount/interval, or price/product swapped.
- Changing the tunnel host invalidates the webhook destination, default payment link and previously issued links.

## 10. Local Sandbox E2E preparation (Phase 4D prep, local Windows PC)

Scope: local machine + Paddle Sandbox only. Server deployment is out of scope. No secret values are recorded here.

### 10.1 Windows clock (must be accurate before any webhook test)
Webhook signatures tolerate **5 seconds**; the tolerance must not be widened to hide a wrong clock.
- Check: compare `Get-Date -AsUTC`/`(Get-Date).ToUniversalTime()` with a reliable source (HTTP `Date` header of a public HTTPS site), and `w32tm /query /status` (a healthy clock shows an NTP source and Leap Indicator 0, not "Local CMOS Clock / not synchronized").
- Fix (needs the user, administrator rights): Settings → Time & language → Date & time → turn **Set time automatically** on, then **Sync now**. If it stays "not synchronized", open PowerShell **as Administrator**:
  `w32tm /config /manualpeerlist:"time.windows.com pool.ntp.org" /syncfromflags:manual /update`, then `Restart-Service w32time`, then `w32tm /resync /force`, then `w32tm /query /status`.
- Confirm the date/time zone are right (Bangladesh Standard Time = UTC+6).

### 10.2 Webhook destination vs. local testing
Paddle sends webhooks only to the URL saved on a notification destination. The saved Sandbox destination points at the production domain, so a local app behind a tunnel **receives nothing** from it. For local E2E the owner must, in the Sandbox dashboard, either add a second destination (the tunnel URL `https://<tunnel-host>/webhooks/paddle`, same 11 events) or temporarily repoint the existing one. Each destination has its **own secret**: while testing locally, `PADDLE_SANDBOX_WEBHOOK_SECRET` must be the secret of the destination that points at the tunnel. Keep the production server's `.env` on the production destination's secret.

### 10.3 Local `.env` for tunnel testing (names only)
`APP_URL=https://<tunnel-host>` (the tunnel host, not the production domain), `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES=127.0.0.1,::1`, `PADDLE_ENV=sandbox`, the 7 `PADDLE_SANDBOX_*` values, `AUTH_EMAIL_VERIFICATION=true`. SMTP/mail settings are left as the owner configured them. After changes: `php artisan config:clear`.
Serve through one server only on port 8000 (stop `php artisan serve` if Apache is used, or the reverse), and point the tunnel at it.

### 10.4 Price mapping seeder (done locally, never on the server)
`php artisan db:seed --class=PaddlePackagePriceSeeder` — writes exactly two `subscription_package_prices` rows (Starter and Lifetime, sandbox) via `updateOrCreate`; blank live IDs are skipped; re-running changes nothing. Back up the local database first (`mysqldump`, new file name, gitignored `storage/backups/`).

### 10.5 Scheduler (local)
Separate terminal, kept open for the whole test: `php artisan schedule:work` (runs `paddle:process-webhooks` every minute and `paddle:cleanup-checkouts` hourly). Production uses a cron entry for `schedule:run` instead; not configured here.

## 11. Phase 5 — Local Sandbox environment setup (status 2026-12-12, local clock)

Overall: **BLOCKED** on owner actions (clock, ngrok account/token and domain, Paddle destination + secret). No secret value, token or hostname is recorded here.

| Task | Result | Evidence |
|---|---|---|
| A. Windows clock | **BLOCKED** | Drift about 85,367 s (23 h 43 min) behind three reference servers; Windows Time service running but "Leap Indicator 3 (not synchronized)", source "Local CMOS Clock", no sync ever; session has no Administrator rights. |
| B. HTTPS tunnel | **BLOCKED** (tool installed) | ngrok installed with the official winget package and updated to 3.39.14 (`--url` supported). No ngrok config exists yet: auth token and static domain are owner actions. Apache and `php artisan serve` both listen on port 8000. |
| C. Tunnel destination in Paddle Sandbox | **BLOCKED** | Only the production destination exists (11 events). The local `.env` secret still matches that production destination, not a tunnel destination. |
| D. Local HTTPS configuration | **BLOCKED** | Needs the tunnel hostname and the tunnel destination's secret. `APP_URL` still `http://localhost…`, `SESSION_SECURE_COOKIE` unset. Not changed. |
| E. SMTP | **PASS** | All SMTP keys present (host, port, username, password, from-address). `.env` backed up first; only `MAIL_MAILER` changed `log` → `smtp`; Laravel resolves an `smtps` (implicit TLS, port 465) transport. No connection made, no email sent, deliverability untested. |
| F. Scheduler | **PASS (prepared)** | `paddle:process-webhooks` every minute and `paddle:cleanup-checkouts` hourly at :20, both `withoutOverlapping(10)`; both commands exist. Not started. |
| G. Final verification | see below | |

Configuration changes made in Phase 5: `MAIL_MAILER` (`log` → `smtp`) only. Backup: `storage/backups/env_backup_before_phase5_*.env` (gitignored; identical copy verified; not printed).

Final verification: Sandbox env active; 7/7 sandbox values configured; live unset; trusted proxies loopback-only; scheduler registered; database connection OK (`127.0.0.1` / `reddit_ideas`); two price mappings present (Starter, Lifetime, no duplicates); 0 pending migrations; tests 867 / 4,999, all passing. Not verifiable yet: clock accuracy, tunnel online, tunnel destination, tunnel-destination secret match.

### Owner actions
1. **Clock** (Administrator may be required): Settings → Time & language → Date & time → **Set time automatically** → **Sync now**. If it stays unsynchronized, PowerShell as Administrator: `w32tm /config /manualpeerlist:"time.windows.com pool.ntp.org" /syncfromflags:manual /update`, `Restart-Service w32time`, `w32tm /resync /force`, then `w32tm /query /status` (NTP source, Leap Indicator 0). Do not use `/reliable:yes` on a client PC.
2. **ngrok**: create/sign in to an ngrok account, copy the auth token from the dashboard and run locally `ngrok config add-authtoken <token>` (never put it in chat, Git or docs); claim the free static domain; then, after stopping `php artisan serve` so only Apache serves port 8000, run `ngrok http 8000 --url=https://<your-static-domain>`. The ngrok executable lives in the winget package folder (open a new terminal so PATH refreshes).
3. **Paddle Sandbox destination** (Developer Tools → Notifications): leave the production destination unchanged; check the list first so you do not create a duplicate; **New destination** → type URL → `https://<your-static-domain>/webhooks/paddle` → select the 11 events (`transaction.completed`, `subscription.created`, `.updated`, `.canceled`, `.activated`, `.trialing`, `.past_due`, `.paused`, `.resumed`, `adjustment.created`, `adjustment.updated`) → save → reveal and copy **this destination's** secret key. Put it in the local `.env` as `PADDLE_SANDBOX_WEBHOOK_SECRET` yourself (never paste it into chat).
4. Tell the assistant the tunnel hostname only; it will back up `.env`, set `APP_URL=https://<host>` and `SESSION_SECURE_COOKIE=true`, run `php artisan config:clear` and verify.
5. Later, in a separate terminal kept open during E2E: `php artisan schedule:work`.

## 12. Phase 5D — Local code synchronization status (2026-12-13)

- Branch `remaintask`; HEAD `eee149d` equals `origin/remaintask`; the public server was at `7c32de8`.
- The complete Phase 4A–4C implementation exists in the **working tree only** (37 modified, 45 untracked) and is not deployable from Git until committed.
- Local automated suite: **867 tests / 4,999 assertions / 0 failures**.
- Local DB holds both Sandbox mappings (Starter monthly, Lifetime one-time); no duplicates.
- Localhost cannot receive real Paddle webhooks: the only Sandbox destination is the public URL. Local verification is automated-only; real delivery belongs to the public server (Phase 7).
- No ngrok/cloudflared and no tunnel dependency is required.
- Status: local code synchronization **READY (uncommitted)**. See `docs/paddle-phase-5d-code-synchronization-report.md` and `docs/paddle-phase-5r-live-server-audit-report.md`.
