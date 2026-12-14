# Paddle Phase 4C — Sandbox Credentials, HTTPS Tunnel & Laravel Configuration Setup: Report

Date: 2026-12-12 · Branch: `remaintask` · Environment: Windows + XAMPP, Paddle Sandbox only.
No secret value appears in this report. `.env` contents were never printed (status checks only).

**Outcome:** setup is **partially complete and blocked on the owner**. The safe local configuration is done; the Paddle credentials, the HTTPS tunnel and the two settings that depend on the tunnel hostname are still pending. No payment, migration, seeder, commit or push was performed. The Paddle dashboard was not touched.

## 1. What was inspected

- `.env` (names/status only), `.env.example`, `config/paddle.php`, `config/trustedproxy.php`, `config/services.php`, `bootstrap/app.php`, existing readiness docs and `TrustedProxyTest`.
- Windows environment: installed tunnel tools, Apache/MySQL processes, listening ports, Apache vhosts, hosts file.

## 2. Findings

| # | Finding |
|---|---|
| 1 | **Variable names differ from the task's assumed names.** The code reads `PADDLE_ENV`, `PADDLE_SANDBOX_API_KEY`, `PADDLE_SANDBOX_CLIENT_TOKEN`, `PADDLE_SANDBOX_WEBHOOK_SECRET`, `PADDLE_SANDBOX_PRODUCT_STARTER`, `PADDLE_SANDBOX_PRICE_STARTER`, `PADDLE_SANDBOX_PRODUCT_LIFETIME`, `PADDLE_SANDBOX_PRICE_LIFETIME` (and the matching `PADDLE_LIVE_*`). Names such as `PADDLE_API_KEY` or `PADDLE_STARTER_PRICE_ID` would be silently ignored. `config/services.php` has no Paddle entries. |
| 2 | `.env` contained **no `PADDLE_*` entries at all** (absent, not even empty). No old webhook secret was present, so nothing exposed could be reused. |
| 3 | **No tunnel tool installed**: `cloudflared` and `ngrok` are not on PATH and have no auth folders. `winget` is available (`Ngrok.Ngrok` found). |
| 4 | **Apache and `php artisan serve` both listen on port 8000.** Apache has a vhost on `*:8000` with DocumentRoot `C:/xampp/htdocs/reddit/public` (confirmed serving Laravel: HTTP 200 on `/up` and `/` via the machine's LAN address). A separate `php -S 127.0.0.1:8000` (artisan serve) also runs, so `localhost:8000` likely reaches artisan serve, not Apache. It was not stopped (user's process). |
| 5 | `TRUSTED_PROXIES` support already existed from the previous phase (`config/trustedproxy.php`): loopback list works, wildcard refused in production. No change to `bootstrap/app.php` was needed. |

## 3. Changes made

`.env` (gitignored; values never printed; only these keys touched):

| Key | Action |
|---|---|
| `MAIL_MAILER` | changed from `smtp` to `log` (no real email is sent during the test; restore `smtp` afterwards if wanted) |
| `TRUSTED_PROXIES` | added: `127.0.0.1,::1` (loopback only, no wildcard) |
| `PADDLE_ENV` | added: `sandbox` |
| `PADDLE_SANDBOX_API_KEY`, `_CLIENT_TOKEN`, `_WEBHOOK_SECRET`, `_PRODUCT_STARTER`, `_PRICE_STARTER`, `_PRODUCT_LIFETIME`, `_PRICE_LIFETIME` | added **empty** placeholders for the owner to fill locally |

Deliberately **not** changed, and why:
- `APP_URL` — there is no verified tunnel hostname; none was invented.
- `SESSION_SECURE_COOKIE` — setting it to `true` before HTTPS exists could break local login over plain http. Set it together with `APP_URL`.
- `AUTH_EMAIL_VERIFICATION` — remains `true`.
- No `PADDLE_LIVE_*` entries were added (live remains unset).

`tests/Feature/TrustedProxyTest.php`: made independent of the developer's local `.env`. After `TRUSTED_PROXIES` was set locally, two of its tests failed because they assumed it was unset; the test now pins `trustedproxy.proxies` to null in `setUp` and checks the "default is no trust" rule by evaluating the config file in a clean process.

`php artisan config:clear` was run. Application source, migrations, seeders and `bootstrap/app.php` are unchanged.

## 4. Status (Yes/No, no values)

**A. Credentials**
- `PADDLE_ENV` = sandbox
- API key configured: **No**
- Client token configured: **No**
- Rotated webhook secret configured: **No**
- Starter product ID / price ID configured: **No / No**
- Lifetime product ID / price ID configured: **No / No**
- Live credentials empty: **Yes**

**B. HTTPS tunnel**
- Provider: none installed
- Hostname: none (not invented)
- Tunnel status: not configured
- Local Apache connectivity: **Yes** (tested directly against Apache)
- Public HTTPS connectivity: **No** (cannot be tested without a tunnel)

**C. Laravel configuration**
- `APP_URL` uses HTTPS: **No** (deferred)
- `TRUSTED_PROXIES` configured: **Yes** (loopback, not wildcard)
- `SESSION_SECURE_COOKIE` enabled: **No** (deferred)
- `MAIL_MAILER=log`: **Yes**
- `AUTH_EMAIL_VERIFICATION=true`: **Yes**

**D. Paddle dashboard:** owner-reported only. Not independently verified.

## 5. Verification performed

- Resolved-config status check: sandbox environment, all 7 sandbox values EMPTY, live all empty, trusted proxies set and not wildcard, mailer `log`, email verification true.
- Tests: `TrustedProxyTest` 9 tests / 27 assertions OK; full suite **867 tests, 4,999 assertions, OK**; Pint passed on the changed test file.
- What the tests cover (not a live tunnel run): HTTPS URL/asset/redirect generation behind the trusted proxy, signed verification links bound to scheme+host, untrusted forwarded headers ignored, webhook bad-signature still 403.
- Not possible yet: HTTPS public reachability, live check that a real tunnel reaches Laravel, secure-cookie behaviour, real Paddle webhook delivery.

## 6. Owner actions required

1. **Enter credentials locally** in `c:\xampp\htdocs\reddit\.env` (never paste them into chat or reports), from the Paddle **Sandbox** dashboard:
   - API key: Developer Tools → Authentication → API keys.
   - Client-side token (starts with `test_`): same page.
   - Webhook secret: Developer Tools → Notifications → the destination → secret key (use the newly rotated one).
   - `pro_…` product IDs: Catalog → Products. `pri_…` price IDs: each product's prices. Starter and Lifetime price IDs must differ.
2. **Stop `php artisan serve`** so port 8000 reaches Apache.
3. **Create the tunnel** (recommended: ngrok): `winget install Ngrok.Ngrok`; `ngrok config add-authtoken <your token>` (run locally); claim the free static domain in the ngrok dashboard; `ngrok http 8000 --url=https://<your-domain>` (older versions: `--domain`; check `ngrok http --help`). Cloudflare Tunnel needs a domain on Cloudflare; Quick Tunnels change URL on restart and are not suitable.
4. **Send the hostname** so `APP_URL=https://<host>` and `SESSION_SECURE_COOKIE=true` can be set, `config:clear` re-run and the setup re-verified.
5. **Confirm in the Paddle dashboard (not verified by me):** webhook destination `https://<host>/webhooks/paddle`; Default Payment Link on the same host; all 11 events subscribed (`transaction.completed`, `subscription.created/activated/updated/trialing/past_due/paused/resumed/canceled`, `adjustment.created/updated`); the secret in `.env` is the rotated one.
6. **Scheduler:** in a separate terminal run `php artisan schedule:work` and keep it open for the whole Sandbox test. It runs `paddle:process-webhooks` every minute (retries, activation after email verification) and the hourly checkout cleanup. It was not started automatically.

## 7. Remaining blockers

Paddle credentials and IDs (7 values), tunnel + hostname, `APP_URL`/`SESSION_SECURE_COOKIE`, port-8000 conflict, owner confirmation of the dashboard settings, then (next phase) the price seeder via `php artisan db:seed --class=PaddlePackagePriceSeeder` and the catalog verification.

Work stopped here. Phase 4D was not started.
