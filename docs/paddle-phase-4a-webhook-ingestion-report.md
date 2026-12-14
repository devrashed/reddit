# Phase 4A Report – Paddle Webhook Ingestion

**Project:** Reddit Opportunity Radar / Reddit Business Lab
**Stack:** Laravel 12 · PHP 8.2+ · MySQL/MariaDB · `paddlehq/paddle-php-sdk` v1.21.0 · Paddle Sandbox (no Laravel Cashier)
**Branch:** `remaintask` · **Status:** implemented and tested locally, **not committed, not pushed**
**Legend:** **Implemented** = code exists · **Tested** = covered by an automated test · **Unverified** = not exercised against real Paddle or a real server

## Scope

Phase 4A receives, authenticates, validates and persists Paddle webhook events. It deliberately does **not** change checkout status, create subscriptions or payment records, activate accounts, or grant paid access. Those belong to Phase 4B.

Approved decisions used: Design B′ (a verified payment is stored as `paid` on the checkout; subscription + payment are created only after payment **and** email verification, in 4B), manual subscriptions untouched, email verification mandatory for paid access regardless of `AUTH_EMAIL_VERIFICATION`, no new tables.

---

## 1. Implementation Summary

- New endpoint `POST /webhooks/paddle` (route name `webhooks.paddle`).
- The raw request body is authenticated with the `Paddle-Signature` header using the SDK's own `Verifier`.
- Only authenticated bodies are parsed. A valid event is stored in the existing `paddle_webhook_events` table with status `received`, `attempts = 0`, `processed_at = null`, `next_attempt_at = null`.
- `received` is the explicit "deferred processing" state. No processor class was added in 4A; Phase 4B will pick up `received` rows.
- Duplicate deliveries are acknowledged without creating a second row.

**Baseline before work:** 719 tests, 4,147 assertions (matches the earlier reported figure).
**After Phase 4A:** 739 tests, 4,245 assertions, all passing.

## 2. Files Created

| File | Purpose |
|---|---|
| `app/Http/Controllers/Webhooks/PaddleWebhookController.php` | Thin invokable controller; maps outcomes to HTTP responses; logs reason codes only. |
| `app/Services/Payments/Paddle/PaddleWebhookIngestor.php` | Verifies signature, validates payload shape, stores the event, resolves duplicates. |
| `app/Services/Payments/Paddle/Exceptions/PaddleWebhookRejectedException.php` | Carries a safe reason code and HTTP status for a refused delivery. |
| `routes/webhooks.php` | Registers the webhook route outside the `web` middleware group. |
| `tests/Feature/Payments/PaddleWebhookIngestionTest.php` | 20 tests / 98 assertions. |
| `docs/paddle-payment-architecture-audit.md` | Audit report from the previous step (documentation only). |

## 3. Files Modified

| File | Change |
|---|---|
| `app/Services/Payments/Paddle/PaddleConfig.php` | Added `webhookSecret()` (sandbox only, non-empty secret, otherwise throws) and `webhookToleranceSeconds()` (must be ≥ 1, otherwise throws). |
| `bootstrap/app.php` | `withRouting(then: …)` loads `routes/webhooks.php` with no middleware group; added the `Route` facade import. |

No other existing file was changed. No existing test was changed.

## 4. Webhook Security Implementation

| Control | How it works |
|---|---|
| No session / CSRF / cookies | The route is registered outside the `web` group, so there is no `StartSession`, CSRF check, cookie encryption or `EnsureUserIsActive`. This is the CSRF exemption for this route only; all other routes keep CSRF. |
| Authentication | `Paddle-Signature` header is the only credential. |
| Raw body | `$request->getContent()` is verified byte-for-byte before any JSON parsing. |
| Environment separation | `PaddleConfig::webhookSecret()` calls `assertSandbox()`. A `live`, unknown or empty environment fails closed (HTTP 503, nothing stored); the live secret is never used. |
| Secret handling | Secret read from config only; wrapped in the SDK's `#[\SensitiveParameter]` `Secret`; never logged or returned. |
| Timestamp tolerance | From `paddle.webhook_tolerance_seconds` (default 5). A value below 1 is refused, because the SDK treats 0 as "no timestamp check". |
| Size limit | Bodies over 1 MiB are refused (413). |
| Payload validation | `event_id` must match `evt_[A-Za-z0-9]{1,60}` (column is 64 chars); `event_type` must be dotted lowercase (`a.b`), max 80 chars. |
| Logging | Rejections log only a short reason code (`signature_missing`, `signature_invalid`, `payload_malformed`, `payload_too_large`). Never the body, header, secret or payment data. |
| Error responses | Generic JSON messages; no exception text. |
| Payload at rest | `PaddleWebhookEvent::payload` is `encrypted:array` (existing cast). |

**HTTP response map**

| Situation | Status |
|---|---|
| Stored, or already stored (duplicate) | 200 `{"status":"ok"}` |
| Signature missing / invalid / stale / future | 403 |
| Signed but malformed JSON, missing or invalid event id or type | 400 |
| Body over 1 MiB | 413 |
| Non-POST | 405 |
| Environment not sandbox / secret missing / tolerance invalid | 503 |
| Database or unexpected failure (event **not** stored) | 500 (Paddle retries) |

## 5. Signature Verification Details

- Uses the installed SDK API (v1.21.0): `Paddle\SDK\Notifications\Verifier` and `Paddle\SDK\Notifications\Secret`. Nothing invented.
- The ingestor wraps the raw body and header in a PSR-7 request (`GuzzleHttp\Psr7\Request`, available through the existing `php-http/guzzle7-adapter` dependency) and calls `Verifier::verify()`.
- Header format (Paddle): `ts=<unix timestamp>;h1=<hex HMAC-SHA256 of "<ts>:<raw body>" with the endpoint secret>`. Several `h1` values are accepted (secret rotation).
- Timestamp window: rejects both stale (`ts + tolerance < now`) and future (`ts - tolerance > now`) values.
- The SDK parser throws on unknown header keys; the ingestor catches every `Throwable` and treats it as an invalid signature.
- Test fixtures are signed with `hash_hmac('sha256', "{ts}:{body}", secret)` in the test itself, independent of SDK code, so the test checks the documented format rather than the SDK against itself.

## 6. Event Storage and Idempotency

Stored per event: `provider_event_id`, `event_type`, `occurred_at`, `received_at`, `status = received`, `attempts = 0`, encrypted `payload` (full decoded body).

- `occurred_at` is parsed from the payload's `occurred_at`; if missing or unparseable it is stored as null.
- **Bug found and fixed by the tests:** the first version stored `occurred_at` as a UTC clock time while the app timezone is `Asia/Dhaka` (`config/app.php`), so it read back 6 hours off. It is now converted with `setTimezone(config('app.timezone'))` before storing.
- Retry fields (`attempts`, `next_attempt_at`, `last_error`, `processed_at`) are left untouched and ready for 4B. Stored events are never updated or deleted by 4A.
- Unknown event types are stored the same way; they trigger nothing.

## 7. Duplicate Delivery Handling

- The existing unique index on `paddle_webhook_events.provider_event_id` is the arbiter.
- The ingestor inserts and catches `UniqueConstraintViolationException`; it does not "check then insert", so concurrent duplicates are safe.
- A duplicate returns 200. The first stored row is never overwritten, even if the retry body differs.
- A database failure that is not a duplicate returns 500, never a false acknowledgement.

## 8. Database Changes

**None.** No migration was created, edited or run. The existing `paddle_webhook_events` table and unique index are used as they are. No tables or columns were added.

## 9. Automated Test Results (new)

`PaddleWebhookIngestionTest`: **20 passed, 98 assertions.** Signed fixtures follow Paddle's documented signature format.

| # | Requirement | Test(s) |
|---|---|---|
| 1 | Valid sandbox signature | `valid_sandbox_signature_is_accepted_and_stored` |
| 2 | Missing signature | `missing_signature_is_rejected` |
| 3 | Invalid signature | `invalid_signatures_are_rejected` (8 variants: wrong secret, live secret, tampered body, garbage, unknown key, no hash, no timestamp, truncated hash) |
| 4 | Stale timestamp | `stale_and_future_timestamps_…`, `the_configured_tolerance_is_enforced` |
| 5 | Malformed payload | `malformed_signed_payloads_are_rejected_without_storing` |
| 6 | Missing event id | `missing_or_invalid_event_id_and_type_are_rejected` |
| 7 | Duplicate event id | `duplicate_delivery_is_acknowledged_without_a_second_record` |
| 8 | Concurrent duplicates | `concurrent_duplicate_delivery_is_resolved_by_the_unique_index` |
| 9 | Unknown event type | `unknown_event_types_are_stored_and_trigger_nothing` |
| 10 | Encrypted storage | `payload_is_encrypted_at_rest` |
| 11 | CSRF-exempt | `webhook_route_has_no_session_csrf_or_user_middleware`, `webhook_does_not_depend_on_a_session_or_login` |
| 12 | Invalid environment/config | `live_or_unknown_environment_fails_closed…`, `missing_webhook_secret_or_invalid_tolerance_fails_closed` |
| 13–16 | No subscription / payment / checkout change / paid access | `a_valid_payment_event_changes_nothing_else` |
| – | Extra | oversized body, non-POST, persistence failure leaks nothing, rejection logs contain no secrets |

**How two tests differ from what the names suggest:**
- *CSRF:* Laravel skips CSRF verification under PHPUnit, so a real "request without a token" test would prove nothing. The test instead asserts the route has no `web`, session, CSRF, cookie or user middleware.
- *Concurrency:* simulated by inserting the same event id between the request's start and its insert, which exercises the unique-index path deterministically. It is not a real parallel run.

## 10. Regression Test Results

- Full suite: **739 passed, 4,245 assertions** (719 + 20 new). No pre-existing failures.
- Manual subscription tests and existing checkout tests (`tests/Feature/Payments`, 79 tests) pass.
- Laravel Pint: **passes**. It flagged only the two new files, for CRLF line endings introduced by a Python edit on Windows; fixed with Pint.
- Order of runs: the full suite ran before the Pint formatting fix; the `tests/Feature/Payments` folder (79 tests) and `pint --test` were re-run after it. The full suite was not repeated after formatting.
- `php artisan route:list --path=webhooks` shows the single route `POST webhooks/paddle`.
- Test database is in-memory SQLite (`phpunit.xml`); the real database and Paddle were never touched.

## 11. Remaining Limitations

**Unverified**
- No real Paddle Sandbox webhook has been sent; behaviour against Paddle's actual delivery is untested.
- Server readiness: sandbox webhook secret in `.env`, public HTTPS URL, and the Paddle notification destination were not checked or changed (out of scope).

**Known limits**
- `paddle_webhook_events` has no `environment` column, so events are not tagged sandbox/live. Safe now because only sandbox is accepted; a decision is needed before Phase 4E (live).
- The 5-second tolerance can reject legitimate deliveries if the server clock drifts (configurable).
- No IP allow-list or rate limit on the endpoint; the signature check is the gate.
- Stored events stay `received`. Nothing reads them yet, so Paddle payments are still never confirmed (by design in 4A).
- `__MACOSX/` was already untracked and was left alone.

## 12. Phase 4B Dependencies

1. **Event processor:** takes `received` events, sets `processed_at` / `attempts` / `next_attempt_at` / `last_error`, with retry.
2. **Checkout `paid` state** plus a locked, idempotent `activateIfReady()` service (Design B′).
3. **Decision needed:** what happens to an event with no matching local checkout (park for retry, or mark as needing review).
4. **Unique index** on `subscription_checkouts.subscription_id`.
5. **`Verified` event listener** that calls the same activation function (the app has no listeners today).
6. **Event validation** against the local checkout: user, checkout id, price id, currency, amount, customer.
7. **Event ordering** by `occurred_at` versus `subscriptions.last_provider_event_at`.
8. **Paid-access gate** that requires a verified email regardless of `AUTH_EMAIL_VERIFICATION`.
9. **Lifecycle handlers:** renewals (keep `expires_at` at the period end plus grace, so the hourly expiry cron does not expire paying customers), cancel, past_due, refunds/adjustments.

---

*Stopped after Phase 4A. Phase 4B has not been started and needs explicit approval.*
