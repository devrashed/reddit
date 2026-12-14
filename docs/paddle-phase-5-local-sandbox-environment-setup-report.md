# Paddle Phase 5 — Local Sandbox Environment Setup: Report

Date (local clock): 2026-12-12 · real date 2026-12-13 (see Task A) · Branch: `remaintask` · Environment: local Windows PC + Paddle Sandbox.
No secret value, token or tunnel hostname appears here. No Live API call, no payment, no checkout, no webhook test, no migration or seeder run, no fake record, no commit or push.

## A. Overall decision: BLOCKED

Three prerequisites need the owner: the Windows clock, the ngrok account/token/domain, and a Paddle Sandbox tunnel destination with its own secret. Everything that could be done safely is done. Phase 6 was not started.

## B. Task results

| Task | Result | Evidence |
|---|---|---|
| A. Windows clock | **BLOCKED** | Drift about 85,367 s (23 h 43 min) behind three reference servers (Google, Cloudflare, Microsoft `Date` headers). Windows Time service running, but "Leap Indicator 3 (not synchronized)", Stratum 0, source "Local CMOS Clock", no successful sync ever. Session has no Administrator rights; Windows permissions were not bypassed. Acceptance (synchronized, drift within 2 s) not met. |
| B. HTTPS tunnel | **BLOCKED** (tool installed) | ngrok installed with the official winget package. The first install was 3.3.1 (no `--url`, likely too old for the ngrok service) and was updated with `ngrok update` to 3.39.14 (`--url` supported). No ngrok config exists, so the auth token and static domain are owner actions. No tunnel is online; tunnel availability, certificate, routing to the local app and webhook-POST passthrough are unverified. |
| C. Tunnel destination in Paddle Sandbox | **BLOCKED** | API read: exactly one destination exists (`https://uniquebizidea.com/webhooks/paddle`, active, 11/11 events, none missing or extra). It was left unchanged. The local `.env` secret matches this production destination, not a tunnel destination. |
| D. Local HTTPS configuration | **BLOCKED** | Requires the tunnel hostname and the tunnel destination's secret. `APP_URL` is still `http://localhost…`; `SESSION_SECURE_COOKIE` is unset; not changed. `TRUSTED_PROXIES` remains loopback-only (no wildcard). |
| E. SMTP | **PASS** | All SMTP keys present (host, port 465, username, password, from-address; `MAIL_SCHEME` null). `.env` was backed up first; only `MAIL_MAILER` changed from `log` to `smtp`; `config:clear` run. Laravel resolves an `EsmtpTransport` with scheme `smtps` (implicit TLS). No connection was made, no email was sent; real deliverability is untested. |
| F. Scheduler | **PASS (prepared)** | `paddle:process-webhooks` every minute and `paddle:cleanup-checkouts` hourly at :20, both `withoutOverlapping(10)`; both commands exist in `artisan list`. Not started; no hidden/background process. |
| G. Final verification | **Partial** | See below. |

Task G detail (16 requested items):

| Item | Result |
|---|---|
| 1 Windows clock | BLOCKED |
| 2 Local application availability | PASS (Apache serves Laravel on port 8000; `php artisan serve` also running) |
| 3 Tunnel availability | BLOCKED (no tunnel) |
| 4 Correct tunnel hostname | BLOCKED (none) |
| 5 Paddle destination URL | Only the production URL exists; no tunnel destination |
| 6 All 11 events | PASS on the production destination; tunnel destination not created |
| 7 Tunnel destination secret match | BLOCKED (no tunnel destination) |
| 8 Local `.env` | Sandbox 7/7 configured, `MAIL_MAILER=smtp`, `AUTH_EMAIL_VERIFICATION=true` |
| 9 `APP_URL`, secure cookie | FAIL/BLOCKED (http localhost; secure cookie unset) |
| 10 SMTP | PASS (resolves; delivery untested) |
| 11 Trusted proxy | PASS (loopback only) |
| 12 Scheduler registration | PASS |
| 13 Database connection | PASS (`127.0.0.1`, `reddit_ideas`) |
| 14 Price mappings | PASS (Starter and Lifetime sandbox rows, no duplicates) |
| 15 Pending migrations | PASS (0; 51 ran) |
| 16 Live credential absence | PASS (no live value set) |

## C. Configuration changes

- `MAIL_MAILER`: `log` → `smtp`. No other `.env` key was touched.
- Backup before the change: `storage/backups/env_backup_before_phase5_20261212_1700.env` (gitignored; verified identical to the original with `cmp`; contents not printed). No existing backup was deleted.
- Documentation: `docs/paddle-sandbox-e2e-readiness.md` gained §11 (Phase 5); the unsuitable `/reliable:yes` option was removed from the clock instructions there and in `docs/paddle-phase-4d-local-sandbox-e2e-readiness-report.md` (it must not be used on a normal Windows client PC).
- System change: ngrok installed (winget, user scope) and updated to 3.39.14; no ngrok token was created or stored.

## D. Environment details

- Local server: both Apache (`*:8000`, DocumentRoot `public`) and `php artisan serve` (`127.0.0.1:8000`) listen on port 8000; Apache only is recommended (`artisan serve` is single-process on Windows). Neither process was stopped or started by this phase.
- Tunnel provider: ngrok 3.39.14, installed, unconfigured. Tunnel hostname: none yet (hostname-only will be recorded once the owner supplies it).
- Paddle Sandbox destination: `https://uniquebizidea.com/webhooks/paddle` (production, unchanged).
- Clock: not synchronized, 23 h 43 min behind.
- SMTP mailer: `smtp` (implicit TLS transport resolved).
- Scheduler: registered, not running.

## E. Database safety

No unexpected writes. `subscription_package_prices` still holds the 2 mapping rows from Phase 4D (Starter `pri_…gg6a`, Lifetime `pri_…npyz`; no duplicates); `subscription_checkouts`, `paddle_webhook_events`, `billing_customers`, `subscription_payments` have 0 rows; the 1 earlier manual subscription and 2 users are untouched; 0 pending migrations. No migration or seeder was run in this phase.

## F. Test results

Full suite: **867 tests, 4,999 assertions, OK, 0 failures** — identical to the Phase 4D baseline (no difference). No source file or test was modified. Real webhook delivery was not tested.

## G. Remaining owner actions

1. Clock: Settings → Time & language → Date & time → **Set time automatically** → **Sync now**. If it stays unsynchronized, PowerShell as Administrator: `w32tm /config /manualpeerlist:"time.windows.com pool.ntp.org" /syncfromflags:manual /update`, `Restart-Service w32time`, `w32tm /resync /force`, then `w32tm /query /status` (NTP source, Leap Indicator 0).
2. ngrok: sign in to ngrok, run locally `ngrok config add-authtoken <token>` (never share it), claim the free static domain, stop `php artisan serve` so Apache alone serves port 8000, open a new terminal, then `ngrok http 8000 --url=https://<your-static-domain>`.
3. Paddle Sandbox → Developer Tools → Notifications: leave the production destination unchanged; check the list to avoid a duplicate; create a new URL destination `https://<your-static-domain>/webhooks/paddle` with the 11 events (`transaction.completed`, `subscription.created`, `.updated`, `.canceled`, `.activated`, `.trialing`, `.past_due`, `.paused`, `.resumed`, `adjustment.created`, `adjustment.updated`); copy that destination's own secret into the local `.env` as `PADDLE_SANDBOX_WEBHOOK_SECRET` (never into chat).
4. Provide the tunnel hostname only; the assistant then backs up `.env`, sets `APP_URL=https://<host>` and `SESSION_SECURE_COOKIE=true`, runs `php artisan config:clear` and verifies.
5. For the later E2E, in a separate terminal kept open: `php artisan schedule:work`.
6. SMTP caution: while the clock is a day behind, outgoing mail carries a wrong `Date` header and may be treated as suspicious; fix the clock before testing real registration emails.

## H. Next phase recommendation

Do not start Phase 6 yet. After the owner actions, run a read-only environment re-check; proceed to Phase 6 only when it verifies: clock within 2 s with a valid NTP source; tunnel online with a valid certificate; a request through the tunnel reaches the local Laravel app and does not block webhook POSTs; the tunnel destination shows all 11 events; the local secret matches that destination; `APP_URL` is the tunnel host and the secure cookie is enabled. Sandbox integration is not declared complete: no real Sandbox checkout or webhook has been tested.

Work stopped here, awaiting owner approval.

## I. Phase 5D update (2026-12-13)

The local tunnel plan is superseded; no ngrok/cloudflared is used. Local code is synchronized and test-verified (867/4,999) but uncommitted, and the real Sandbox webhook path is the public server. Public-server issues remain unresolved: stale deployment, `APP_ENV=local`/`APP_DEBUG=true`, zero price mappings, no scheduler cron (see `docs/paddle-phase-5r-live-server-audit-report.md`). SMTP settings were preserved. See `docs/paddle-phase-5d-code-synchronization-report.md`.
