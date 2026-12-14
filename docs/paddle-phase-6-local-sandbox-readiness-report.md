# Paddle Phase 6 — Local Sandbox Integration Readiness & Functional Verification: Report

Date: 2026-12-14 · Branch: `remaintask` · Environment: local (macOS + XAMPP) · Paddle **Sandbox only**.
Local-only phase. No deployment, no tunnel, no Paddle Live, no real checkout/payment, no fake records, no migration/seeder, no source change, no commit/push/stage.

## Status: PADDLE LOCAL SANDBOX READINESS — BLOCKED

All application-level checks pass. Two environment/constraint blockers prevent a complete local real-E2E readiness claim:
1. The app's MySQL service on `127.0.0.1:3306` is not running and cannot be started without admin; the running 3307 instance is a stale copy without Paddle tables.
2. Genuine Paddle webhook delivery cannot reach localhost under the current single public destination and the no-tunnel/no-deploy restrictions.

## A. Environment

| Check | Result |
|---|---|
| PHP / Laravel | 8.5.6 / 12.73.0 |
| `APP_ENV` / `APP_DEBUG` | `local` / `true` (dev defaults; must be `production`/`false` on public) |
| `APP_URL` | `http://localhost:8000` |
| `PADDLE_ENV` | `sandbox` |
| Sandbox credentials | api_key/client_token/webhook_secret present (values not shown) |
| Live credentials | **0 values** |
| Database connectivity | **FAIL** — `127.0.0.1:3306` refused; XAMPP `startmysql` requires root; datadir unreadable |
| SMTP | `smtp`, port 465, `EsmtpTransport` resolved; no email sent |
| Scheduler | Definitions present (`paddle:process-webhooks` every minute; `paddle:cleanup-checkouts` hourly :20); `schedule:list` currently fails because the DB-backed cache is down |

## B. Database

- Required migration files present (50), including the newest `2026_12_12_100000_add_payment_details_and_unique_subscription_...`.
- Schema/indexes/mappings were verified in Phase 5D/5E when 3306 was up: `subscription_package_prices` = 2 (Starter monthly / Lifetime one-time, sandbox, active), no duplicates; unique indexes present.
- In this run the 3306 DB is **not reachable**, so a fresh live DB verification is **BLOCKED**. The running 3307 `reddit_ideas` copy lacks `subscription_package_prices`/Paddle tables and is not a valid substitute.
- The SQLite test suite runs all migrations fresh and passes (schema/ordering exercised).

## C. Checkout

- Pricing section + package selection, `register?plan=`, checkout create/continue/result routes present; `checkout.store` and `checkout.continue` require `auth` + throttle.
- Request accepts only `package_id` (active package); no client-supplied price/amount.
- Server resolves the provider price mapping and runs the catalog verifier before checkout.
- `result()` only displays `completed/cancelled/error/pending`; it never activates access.
- Code/test coverage PASS; no real checkout was initiated (DB also down).

## D. Webhook

- `POST /webhooks/paddle` loaded outside the `web` group (no session/CSRF); signature-only.
- Raw-body verification via Paddle SDK `Verifier`; tolerance **5 s** (unchanged). Missing/invalid signature → 403; unconfigured → 503.
- Duplicate protection via unique `provider_event_id`; malformed payloads → 400; unknown event types are stored then ignored.
- Processor statuses/backoff/attempts/stale-claim; scheduled every minute; post-response processing enabled.
- Handlers: `transaction.completed`, 9 subscription events, `adjustment.created/updated`.
- Automated coverage PASS. **Real Paddle delivery: BLOCKED** (single destination = public URL; no tunnel/deploy).

## E. Payment and activation

- Activation requires a `paid` checkout with stored payment details **and** a verified email; idempotent (completed + subscription id returns early); duplicate active/pending subscription → `needs_review`.
- Browser redirect cannot activate: only the result view renders; `EnsureActiveSubscription` gates paid features on real subscription access.
- Transaction verification, renewal/cancellation (`subscription.*`), refund/chargeback (`adjustment.*`), retry/failure handling all present and test-covered.

## F. Security

| Check | Result |
|---|---|
| Sandbox/Live separation | PASS (`assertSandbox`, separate env arrays, live empty) |
| Secret exposure | PASS — `.env` untracked/gitignored; no `pdl_*` in code/committed tree; JS uses public `data-client-token` only |
| Webhook auth | PASS — signature-only, no session/CSRF |
| Trusted proxy | Default `null`; wildcard refused in production. **Warning:** local `.env` retains `TRUSTED_PROXIES=127.0.0.1,::1` from the abandoned tunnel plan (loopback-only; remove when no proxy). |
| Secure cookies | Local http → `session.secure=NULL` (auto). Public https must set `SESSION_SECURE_COOKIE=true`. |
| Authorization | Checkout/billing require `auth`; member area uses `auth` + `member.verified`; admin uses admin middleware. |

## G. Automated tests

`php artisan test --compact` → **867 passed / 4,999 assertions / 0 failures (172.76 s)**. Matches baseline.

## H. Real webhook limitation

Genuine Paddle webhooks can only be sent to a configured destination. The only Sandbox destination is `https://uniquebizidea.com/webhooks/paddle`; Paddle will not deliver to localhost. With ngrok/cloudflared and public deployment prohibited, **real delivery is BLOCKED**. No alternative mechanism was invented.

## Blockers and owner actions

1. Start the XAMPP MySQL service for `127.0.0.1:3306` (admin), then re-run DB verification. Do not switch `.env` to the stale 3307 copy.
2. Real webhook E2E requires the approved public-server remediation (Phase 5R) or an approved second destination/tunnel (currently disallowed).
3. Optionally clear the leftover local `TRUSTED_PROXIES` when no proxy is used (approval).
4. Any real Sandbox checkout requires the DB up and explicit approval.

Phase 7 not started.
