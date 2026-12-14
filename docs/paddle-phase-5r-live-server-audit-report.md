# Paddle Phase 5R — Live Server Audit & Sandbox Environment Preparation: Report

Date: 2026-12-13 · Branch: `remaintask` · Environment: Paddle **Sandbox only** · Public URL: `https://uniquebizidea.com`.
No secret value (API key, client token, webhook secret, SMTP or DB password) appears in this document. Evidence: read-only SSH inspection, read-only SQL, authenticated Paddle Sandbox GETs, HTTPS probes.

## 1. Overall decision: BLOCKED

The hosted application is reachable and correctly configured for Paddle **Sandbox**, but the deployed code predates Phase 4A/4B/4C, the server has **0** Paddle price mappings, and the public server runs with `APP_ENV=local` and `APP_DEBUG=true`. Real Sandbox webhook E2E is impossible until an approved deployment + migration + seeding + config fix is completed.

## 2. Live server audit

| Item | Finding |
|---|---|
| Hosting | Hostinger shared host; app root `~/domains/uniquebizidea.com/public_html` |
| PHP | CLI 8.2.36; web PHP 8.3.37; required extensions present |
| Laravel / Composer | 12.73.0 / 2.9.8 |
| Git | branch `remaintask`, deployed commit `7c32de8`; working tree clean except 15 deleted `__MACOSX/*` junk files |
| HTTPS | valid Let's Encrypt certificate; HTTP→HTTPS 301; secure cookies |
| Database | MySQL, `u602769946_reddit_ideas` |
| Migrations | 49 ran; new `2026_12_12_100000` migration absent (pending after deploy) |
| Writable | `storage`, `storage/framework/*`, `bootstrap/cache` writable by the account user |
| Logs | 3 ERROR / 27 WARNING on 2026-12-12; two `DecryptException: The MAC is invalid`, one DB connection refused to a local DB name — investigate after the env fix |
| Frontend build | static assets only; no Vite manifest; no node/npm needed |

**Configuration defect (high):** effective `app.env=local`, `app.debug=true`. `app.url=https://uniquebizidea.com/` (trailing slash, minor). `trustedproxy.proxies=NULL`; HTTPS still detected correctly.

## 3. Paddle Sandbox configuration

- `paddle.environment = sandbox`.
- Sandbox api_key/client_token/webhook_secret present; **Live values 0**.
- Authenticated read-only call to `https://sandbox-api.paddle.com` succeeded.
- Notification destinations: exactly 1, `active=true`, `https://uniquebizidea.com/webhooks/paddle`, **11/11** events, missing `[]`, extra `[]`.
- Starter `pro_…7159` / `pri_…gg6a` (USD 2900, month×1); Lifetime `pro_…xn8r` / `pri_…npyz` (USD 9900, one-time) — active and consistent.
- Server webhook-secret fingerprint equals the local previously-verified destination-secret fingerprint. Exact destination match is proven only by a real signed delivery (Phase 7); the destination secret is not readable via API.
- No destination was created, changed, or rotated.

## 4. Database audit

| Table | Rows |
|---|---:|
| users | 2 |
| subscriptions | 1 |
| subscription_packages | 2 (Starter, Lifetime active) |
| subscription_package_prices | **0** |
| subscription_checkouts | 0 |
| subscription_payments | 0 |
| billing_customers | 0 |
| paddle_webhook_events | 0 |

- Starter/Lifetime mappings **missing**; duplicate groups 0; duplicate price IDs 0.
- Unique indexes present (`provider_event_id`, checkout idempotency/transaction, billing customer, payments).
- `subscription_checkouts` lacks `payment_details` and `checkouts_subscription_unique` (new migration not deployed).

**Verified backup** (outside web root, mode 700):
```
path:  ~/backups/paddle_5r/uniquebizidea_db_20261213_172708Z.sql
bytes: 196010
sha256: 6a5c816d0ca0ee38ba37ae08fbe5dd410953f471f23cb0e00c489c5db82a0fb4
"Dump completed" present; users + subscription_package_prices present
```
No migration, seeder, or record change was executed.

## 5. Webhook readiness

- Local implementation: `POST /webhooks/paddle`, outside the `web` middleware group (no session/CSRF), signature-only, 5 s tolerance, unique `provider_event_id`, post-response processing + retry processor.
- **Server: FAIL.** Route returns 404; `routes/webhooks.php` absent; no webhook service classes; `paddle:process-webhooks` command/schedule absent. The `paddle_webhook_events` table and its unique index do exist.

## 6. SMTP and email verification

- `mail.default=smtp`, host/from present, port 465, `EsmtpTransport` resolved (`scheme=NULL`, implicit TLS for 465), `auth.email_verification=true`.
- No email sent; real deliverability untested.

## 7. Scheduler

- `paddle:cleanup-checkouts` registered; `paddle:process-webhooks` missing.
- No cron entries (`crontab -l` empty) → Laravel scheduler not running.
- Required entry: `* * * * * /usr/bin/php ~/domains/uniquebizidea.com/public_html/artisan schedule:run >> /dev/null 2>&1`.

## 8. Tunnel dependency audit

No ngrok/cloudflared code, env var, route, script or config exists on the server. Locally, `config/trustedproxy.php` is generic reverse-proxy support (keep), `.env.example` has a tunnel comment (wording only), `TrustedProxyTest` is legitimate (keep), and historical docs mention tunnels (preserve; supersede the active instructions). Nothing was removed.

## 9. Changes made

- Created and verified the server database backup above.
- Created and deleted temporary audit scripts and the MySQL credentials temp file.
- No application, `.env`, database-record, Paddle, or deployment change. No commit/push.

## 10. Remaining blockers

1. Stale deployment: webhook/activation/continue/plan-registration code not deployed (webhook 404).
2. Zero price mappings on the server.
3. `APP_ENV=local` / `APP_DEBUG=true` on the public site.
4. New migration pending after deployment.
5. No scheduler cron.
6. All Phase 4A–4C code is uncommitted in the local working tree.
7. Exact webhook-secret match provable only by real signed delivery (Phase 7).
8. Public checkout safety plan required before Phase 7 (IP-allowlist register/checkout/billing; keep `/webhooks/paddle` open; do not use maintenance mode).

## 11. Phase 6 readiness

**NOT READY.** Phase 6 may begin only after owner-approved remediation (commit → deploy → migrate → seed → config fix → cron) is executed and re-verified. No Sandbox E2E result is claimed.
