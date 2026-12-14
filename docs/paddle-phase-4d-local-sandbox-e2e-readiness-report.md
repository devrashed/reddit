# Paddle Phase 4D — Local Sandbox E2E Readiness Preparation: Report

Date (local clock): 2026-12-12 · real date 2026-12-13 (see §2) · Branch: `remaintask` · Environment: local Windows PC + Paddle Sandbox. Server deployment out of scope.
No secret value appears here; Paddle IDs are masked. No Live API call, no payment, no checkout, no fake record, no commit or push. The only database write was the local price-mapping seeder (see §4), preceded by a verified backup.

## 1. Overall decision: NOT READY

Database, seeder, webhook code and tests are ready. Three prerequisites are **BLOCKED** on the owner (clock, tunnel, Paddle destination) and are not marked as passing. `PADDLE LOCAL SANDBOX E2E READINESS — READY` is not declared.

## 2. Windows clock — BLOCKED

| Item | Evidence |
|---|---|
| Windows time | 2026-12-12 10:32 UTC (16:32 Bangladesh Standard Time) |
| Reference time (HTTP `Date` of Google, Cloudflare) | 2026-12-13 10:15 UTC |
| Drift | local clock is **23 h 43 min behind** (about 1,423 minutes) |
| Windows Time service | Running, Automatic start |
| Sync status | "Leap Indicator 3 (not synchronized)", Stratum 0, source "Local CMOS Clock", no successful sync ever |
| Administrator rights in this session | No |

The clock was not changed by me (no admin rights, and a silent jump would be a system change the owner should make). Webhook signatures tolerate 5 seconds; the tolerance was not widened. Real webhook tests must not start until this is fixed.

Fix (owner): Settings → Time & language → Date & time → **Set time automatically** on → **Sync now**. If it stays unsynchronized, PowerShell **as Administrator**: `w32tm /config /manualpeerlist:"time.windows.com pool.ntp.org" /syncfromflags:manual /update`, `Restart-Service w32time`, `w32tm /resync /force`, then `w32tm /query /status` (expect an NTP source and Leap Indicator 0).
Side effect: the two seeded rows carry timestamps from the wrong clock (2026-12-12 16:33:28 local); cosmetic.

## 3. Local HTTPS configuration — BLOCKED

| Setting | Status |
|---|---|
| `PADDLE_ENV` | sandbox |
| 7 sandbox credentials | configured (7/7); live unset |
| `TRUSTED_PROXIES` | set, loopback only, no wildcard |
| `AUTH_EMAIL_VERIFICATION` | true |
| `APP_URL` | still `http://localhost…` — **not changed** |
| `SESSION_SECURE_COOKIE` | unset — **not changed** |

No tunnel host exists, so no HTTPS `APP_URL` can be set without inventing one. The correct `APP_URL` for local tunnel testing is the tunnel host, **not** `uniquebizidea.com`. `SESSION_SECURE_COOKIE=true` is deferred until HTTPS exists (it could break login over plain http).

## 4. Seeder execution and idempotency — DONE (local only)

- Target confirmed before running: host `127.0.0.1`, database `reddit_ideas`, `APP_ENV=local`.
- Preview (read-only): exactly 2 writes — Starter and Lifetime, sandbox; live skipped (blank IDs); 0 existing mapping rows.
- Backup: `storage/backups/reddit_ideas_before_paddle_price_seed_20261212_1635.sql`, 179,787 bytes, contains `subscription_package_prices`, "Dump completed" present, gitignored, no existing backup overwritten; the temporary credential file was deleted.
- Command run (once, then a second time): `php artisan db:seed --class=PaddlePackagePriceSeeder --no-interaction`.
- Result: row 1 Starter `pri_…gg6a` / `pro_…7159`, monthly, USD, active; row 2 Lifetime `pri_…npyz` / `pro_…xn8r`, one_time, USD, active.
- Idempotency: after the second run, rows, IDs and timestamps identical; 2 rows; 0 duplicate (package, environment) groups; 0 duplicate price IDs.
- Unrelated data: table checksums for `users`, `subscriptions`, `subscription_packages`, `subscription_payments`, `subscription_checkouts`, `billing_customers`, `paddle_webhook_events` identical before and after.
- Never run against the server or production.

## 5. Database mapping verification — PASS

- Each package resolves to exactly one active mapping through `PaddlePaymentService::packagePrice()`.
- Both mappings pass the remote `PaddleCatalogVerifier::verify()` (read-only GETs to Sandbox): amount, USD, interval, active status, price↔product.
- 0 pending migrations; `paddle_webhook_events`, `subscription_package_prices`, `subscription_checkouts`, `billing_customers` exist with their unique indexes (event ID, price ID, transaction ID, idempotency key, customer).
- `subscription_checkouts`, `paddle_webhook_events`, `billing_customers`: 0 rows. 1 earlier manual subscription, 2 users untouched. No fake payments or subscriptions.

## 6. Webhook implementation readiness — PASS (code)

`POST /webhooks/paddle`, no session/CSRF middleware, signature-only authentication; tolerance 5 s (unchanged); unique index on `provider_event_id` for duplicate protection; processing after the response plus the per-minute processor with retry/backoff; failure handling covered by `PaddleWebhookIngestionTest` and `PaddleWebhookEndToEndTest`. The route does not depend on the URL scheme, so it is compatible with an HTTPS tunnel. Real delivery from Paddle is unproven.

## 7. HTTPS tunnel readiness — BLOCKED

- `ngrok` and `cloudflared` not installed; no tunnel running; `winget` available.
- Apache (vhost `*:8000`) and `php artisan serve` (`127.0.0.1:8000`) both listen on port 8000; use one server only and point the tunnel at it.
- **Finding:** the saved Sandbox destination points at `https://uniquebizidea.com/webhooks/paddle`. Paddle sends webhooks only to that URL, so a local app behind a tunnel would receive nothing. For local E2E the owner must add a second destination (or temporarily repoint) to `https://<tunnel-host>/webhooks/paddle` with the same 11 events. Each destination has its own secret, so the local `PADDLE_SANDBOX_WEBHOOK_SECRET` must be the tunnel destination's secret; the production server keeps the production one. This is a dashboard action for the owner.
- Suggested tunnel: `winget install Ngrok.Ngrok`; `ngrok config add-authtoken <token>` (locally); claim a free static domain; `ngrok http 8000 --url=https://<your-domain>` (older versions `--domain`).
- Whether ngrok's free-plan interstitial affects Paddle's POST requests: not verified.

## 8. Scheduler readiness — READY (not started)

`paddle:process-webhooks` (every minute, `withoutOverlapping`) and `paddle:cleanup-checkouts` (hourly at :20) are registered. Local command, in a separate terminal kept open for the whole test: `php artisan schedule:work`. Not started; no cron changes.

## 9. SMTP configuration preservation — PASS

No SMTP setting (`MAIL_HOST`, port, credentials, encryption, from-address) was touched. `MAIL_MAILER` is `log` from the earlier setup step the owner requested; it is not an SMTP setting. Set it back to `smtp` for real verification emails.

## 10. Automated test results

Full suite: **867 tests, 4,999 assertions, OK**. No source file or test was modified in this phase.

## 11. Remaining manual actions

1. Sync the Windows clock and confirm with `w32tm /query /status` (§2).
2. Install the tunnel and provide its hostname.
3. In Paddle Sandbox, add or repoint a destination to `https://<tunnel-host>/webhooks/paddle` with the 11 events; put that destination's secret in the local `.env`.
4. Run a single server on port 8000.
5. Then `APP_URL=https://<tunnel-host>`, `SESSION_SECURE_COOKIE=true`, `php artisan config:clear` (can be applied on request).
6. Start `php artisan schedule:work`.

## 12. Next phase recommendation

After items 1–5, run a read-only re-verification (clock accuracy, tunnel answers on `/webhooks/paddle`, secret matches the tunnel destination). If it passes, proceed to the Sandbox E2E (registration → checkout → webhook → email verification → activation). No payment integration claim is made until a real Sandbox checkout, webhook delivery, payment verification and subscription activation are tested.

Documentation: `docs/paddle-sandbox-e2e-readiness.md` was extended (§10) with the clock instructions, the destination/secret finding and the seeder and scheduler commands.

Work stopped here; no further feature work was started.

## 13. Phase 5D update (2026-12-13)

The tunnel strategy is superseded. The local working tree now contains the complete Phase 4A–4C implementation (webhook ingestion, signature verification, idempotency, activation, email-verification sync, renewal/cancellation, refund/chargeback, retry) plus `routes/webhooks.php`; the full suite passes at 867/4,999. This code is still uncommitted (37 modified, 45 untracked) and not deployed. Localhost cannot receive real Paddle webhooks because the single Sandbox destination points at the public URL. See `docs/paddle-phase-5d-code-synchronization-report.md`.
