# Phase 4B Report – Paddle Payment Verification & Subscription Activation Core

**Project:** Reddit Opportunity Radar / Reddit Business Lab
**Stack:** Laravel 12 · PHP 8.2+ · MySQL/MariaDB · `paddlehq/paddle-php-sdk` v1.21.0 · Paddle Sandbox (no Laravel Cashier)
**Branch:** `remaintask` · **Status:** implemented and tested locally, **not committed, not pushed, migration not applied to the application database**
**Legend:** **Implemented** = code exists · **Tested** = covered by an automated test · **Unverified** = not exercised against real Paddle or a real server

## Scope

Phase 4B processes the webhook events stored by Phase 4A, verifies Paddle payments against the local checkout, and activates subscriptions idempotently under Design B′:

> Verified Paddle payment **AND** verified email = active subscription.

Not part of this phase (Phase 4C): registration-to-checkout workflow, auto-login after registration, Billing page changes, navigation changes.

**Note on the request:** the Phase 4B prompt was cut off at "Step 9: Paid…". Steps 1–8 were implemented as written. The wider paid-access gate (verified email required on every paid route regardless of `AUTH_EMAIL_VERIFICATION`) was **not** implemented and is listed under Phase 4C. Activation itself already ignores that flag.

---

## 1. Implementation Summary

- A webhook processor takes events stored as `received`, runs the right handler, and records the outcome with attempts, retry time and last error.
- `transaction.completed` is checked field by field against what the server stored when it created the transaction. A matching payment turns the checkout into `paid`.
- One activation service, `activateIfReady()`, creates the `Subscription` and `SubscriptionPayment` together, in one database transaction, only when the checkout is `paid` and the user's email is verified.
- The service is called from three places: the webhook processor (payment arrives last), a `Verified` event listener (verification arrives last), and a scheduled sweep (safety net).
- Subscription lifecycle (renewals, cancel, past due, pause/resume) and refunds/chargebacks follow verified Paddle events.
- Events are processed right after the webhook response is sent; the scheduled command `paddle:process-webhooks` (every minute) handles retries and anything missed.

**Test baseline:** 739 passed before Phase 4B → **808 passed, 4,678 assertions** after (69 new tests). Pint passes.

## 2. Files Created

| File | Purpose |
|---|---|
| `app/Services/Payments/Paddle/PaddleWebhookProcessor.php` | Claims events atomically, routes by type, applies retry/backoff, never deletes events. |
| `app/Services/Payments/Paddle/PaddleTransactionEventHandler.php` | `transaction.completed`: payment validation, `paid` state, activation call, renewals. |
| `app/Services/Payments/Paddle/PaddleLifecycleEventHandler.php` | `subscription.*` lifecycle and `adjustment.*` refunds/chargebacks. |
| `app/Services/Payments/Paddle/PaddleWebhookOutcome.php` | Handler result: processed, ignored, review, defer. |
| `app/Services/Payments/Paddle/PaddleFormat.php` | Minor-unit amount and timestamp (timezone) conversions. |
| `app/Services/Subscriptions/PaddleActivationService.php` | `activateIfReady()`, scheduled sweep, per-user activation. |
| `app/Services/Subscriptions/PaddleActivationResult.php` | Enum: Activated, AlreadyCompleted, NotPaid, AwaitingEmail, UserInactive, Conflict. |
| `app/Listeners/ActivatePaidCheckoutAfterEmailVerification.php` | Handles Laravel's `Verified` event. |
| `app/Console/Commands/ProcessPaddleWebhookEvents.php` | `paddle:process-webhooks` command. |
| `database/migrations/2026_12_12_100000_add_payment_details_and_unique_subscription_to_subscription_checkouts_table.php` | Adds `payment_details` JSON and a unique index on `subscription_id`. |
| `tests/Concerns/BuildsPaddleWebhookFixtures.php` | Paddle-shaped payload builders for tests. |
| `tests/Feature/Payments/PaddlePaymentProcessingTest.php` | 46 tests. |
| `tests/Feature/Payments/PaddleLifecycleEventsTest.php` | 18 tests. |
| `tests/Feature/Payments/PaddleWebhookEndToEndTest.php` | 5 tests (real signed HTTP calls). |

## 3. Files Modified

| File | Change |
|---|---|
| `app/Services/Payments/Paddle/PaddleWebhookIngestor.php` | `ingest()` now returns the stored event (or null for a duplicate). |
| `app/Http/Controllers/Webhooks/PaddleWebhookController.php` | Processes the stored event after the response is sent (guarded by config). |
| `app/Models/SubscriptionCheckout.php` | `payment_details` added to fillable and cast as array. |
| `config/paddle.php` | New `process_webhooks_after_response` key (default true). |
| `routes/console.php` | Schedules `paddle:process-webhooks` every minute, no overlap. |
| `app/Services/Subscriptions/SubscriptionNotifier.php` | Expiry reminders now only for `payment_provider = manual` (Paddle subscriptions renew themselves). |
| `app/Services/Account/EmailChangeService.php` | Fires `Verified` when confirming a new address verifies a previously unverified account. |
| `tests/Concerns/InteractsWithPaddle.php` | Test config sets `process_webhooks_after_response = false`, so the Phase 4A tests are unchanged. |

No existing manual subscription code (`SubscriptionService`, admin controllers) was changed.

## 4. Event Processing

**Status flow:** `received → processing → processed | ignored | needs_review | failed`

| Rule | Behaviour |
|---|---|
| Claiming | An atomic `UPDATE` moves `received → processing` and increments `attempts`. A second worker's claim updates zero rows and is refused. |
| Crashed worker | An event stuck in `processing` for more than 10 minutes is claimable again. |
| Never twice | `processed`, `ignored`, `needs_review` and `failed` events are never claimed again. |
| Transient failure | Back to `received`, `next_attempt_at` set with backoff (1, 5, 15, 60, 180, 360, 720 minutes), `last_error` = exception class name only. After 8 attempts the event becomes `failed`. |
| Not applicable yet | Retried the same way; after 8 attempts becomes `needs_review`. |
| Unknown event types | `ignored`; nothing is touched. |
| Retention | Events are never deleted. |

**Handled events:** `transaction.completed`, `subscription.created / activated / updated / canceled / past_due / paused / resumed / trialing`, `adjustment.created / updated`.

## 5. Payment Verification (`transaction.completed`)

The event is accepted only if all of these match what the server stored:

- Local checkout exists (matched by transaction id) and is in a payable state.
- `custom_data`: checkout id, user id, checkout reference (idempotency key) and environment all match.
- Paddle customer id matches the user's stored billing customer.
- Exactly one item, quantity 1, with the checkout's stored price id; a server-side price mapping for that package must exist.
- Currency matches, and the amount matches the **package snapshot** price (not the current package price). Accepted: total equals the price, or subtotal equals the price and total equals subtotal plus tax. A discount is never accepted.
- Transaction status is `completed` with at least one captured payment attempt.
- Monthly purchases must carry a Paddle subscription id; lifetime purchases must not.

**Outcomes**

| Situation | Result |
|---|---|
| No matching checkout | Event `needs_review` (`no_matching_checkout`); nothing created, nobody touched, not retried. |
| Matched but inconsistent | Event and checkout `needs_review` with a safe reason code; no activation. |
| Checkout already `needs_review` | Event `needs_review`; checkout not paid. |
| Duplicate delivery or same transaction under a new event id | Idempotent; no second subscription or payment. |
| Late payment on an expired/failed checkout | Honoured (real money). |
| User already has an active or pending subscription (including a manual request) | Checkout and event `needs_review`; no second subscription. |
| Inactive user | Payment kept as `paid`; event `needs_review` (`user_inactive`). |

## 6. Checkout Payment State

Uses the existing `subscription_checkouts` table. Status values in use: `processing`, `created`, `failed`, `expired`, plus new **`paid`**, **`completed`**, **`needs_review`**.

- `paid`: payment verified; facts stored in `payment_details` (transaction/subscription/customer/price ids, minor-unit totals, billing period, invoice number); `completed_at` set.
- `completed`: activated; `subscription_id` set.
- `needs_review`: held for a person; `failure_reason` explains why.
- A `paid` checkout is never treated as an ordinary unpaid one: new payments, the cleanup command and the manual request path all see it as paid.

## 7. Activation Service

`PaddleActivationService::activateIfReady(SubscriptionCheckout)`:

1. Locks the user, then the checkout (same order as `PaddleCheckoutService::start`, so the two cannot deadlock).
2. Returns `AlreadyCompleted` if already activated, `NotPaid` if the status is not `paid`.
3. Returns `AwaitingEmail` if the user's email is not verified (checked directly on the user, **not** through `AUTH_EMAIL_VERIFICATION`).
4. Returns `UserInactive` for deactivated users.
5. Expires overdue subscriptions for the user, then refuses if an active or pending subscription exists (checkout → `needs_review`).
6. Creates the Paddle-backed `Subscription` (`payment_provider = paddle`, provider ids, period dates, package snapshot) and the `SubscriptionPayment` (`kind = initial`), then marks the checkout `completed` with `subscription_id`. **All in one database transaction**; any failure rolls everything back and the checkout stays `paid`.

**Expiry rule:** monthly subscriptions get `expires_at = provider period end + 24 hours` (grace for a slightly late renewal webhook). Lifetime subscriptions get `expires_at = null`.

**Callers:** the webhook handler, the `Verified` listener, and the scheduled sweep (`activateReadyCheckouts`). All are safe to call repeatedly or concurrently.

## 8. Email Verification Integration

- `ActivatePaidCheckoutAfterEmailVerification` listens to `Illuminate\Auth\Events\Verified` (auto-discovered; the app had no listeners before).
- It activates the user's paid, not-yet-activated Paddle checkouts only. No paid checkout means it does nothing; an unpaid checkout is never activated.
- Failures are logged (exception class only) and never break email verification; the scheduled sweep retries.
- **Gap closed:** `EmailChangeService` marked an email verified without firing `Verified`, so a paid user verifying that way would never be activated. It now fires the event only when the account was previously unverified.

## 9. Subscription Lifecycle

Field names follow the Paddle SDK notification entities. Every `subscription.*` event carries the full subscription, so one routine applies them all.

| Provider state | Local result |
|---|---|
| active / trialing | Active; `expires_at` = provider period end + 24 h |
| past_due | Active only until the provider period (+ grace) runs out; `provider_status = past_due` |
| scheduled cancel | `cancel_at_period_end = true`, access continues |
| canceled | Cancelled, access ends |
| paused / inactive | Expired locally (there is no paused status); no access |
| resumed | Active again |
| renewal `transaction.completed` | Recorded once as `kind = renewal`; period and `expires_at` extended; customer, price and amount verified |
| approved **full** refund or chargeback | Subscription Cancelled; `provider_status` = `refunded` / `chargeback`; Paddle events can no longer restore it |
| partial refund, credit, chargeback warning, pending/rejected adjustment | Recorded in `paddle_adjustments`; access untouched |
| refund/chargeback before activation | Checkout → `needs_review`, activation blocked |

**Ordering:** an event older than the last applied one (`last_provider_event_at`, compared at second precision) never overwrites newer state. Events for a subscription that is not activated yet (for example, buyer has not verified the email) are retried with backoff, then escalated to `needs_review`.

**Scheduler compatibility:** the hourly expiry command does not expire a paying monthly customer while the provider period plus grace is valid, and it does expire one when they run out. Tested with time travel.

**Reminders:** "expires soon" emails now skip Paddle subscriptions.

## 10. Database Changes

**No new tables.** One migration on `subscription_checkouts`:

- `payment_details` JSON, nullable. Needed because Design B′ must remember verified payment facts between "paid" and "activated", and the encrypted webhook payloads cannot be searched by transaction.
- Unique index `checkouts_subscription_unique` on `subscription_id`. Multiple NULLs stay allowed (verified on MySQL/MariaDB and SQLite).

**Isolated testing:** the migration was run up and down three times on a **throwaway MySQL database** (since dropped) and on a scratch SQLite file. This found a real problem: on MySQL the unique index silently replaces the foreign key's own index, so the first version of `down()` failed. `down()` now adds a plain index first (only if missing), then drops the unique index. Both cycles pass.

**Rollback implications:** rolling back drops `payment_details`, so a checkout that is `paid` but not yet activated would lose the facts needed to activate it (they would have to be rebuilt from its webhook event).

**Not applied** to the application database. Run `php artisan migrate` when ready.

## 11. Automated Test Results

**New: 69 tests** (`PaddlePaymentProcessingTest` 46, `PaddleLifecycleEventsTest` 18, `PaddleWebhookEndToEndTest` 5).

- Payment verification: verified and unverified payers, lifetime, about 20 inconsistent-payment cases, wrong customer/price/currency/amount/discount, tax-exclusive totals, price taken from the snapshot.
- Activation: either order of payment and verification, idempotent repeat calls, inactive user, conflicting active/pending subscription, late payment on an expired checkout, the config flag being ignored.
- Reliability: transient failure rolls back and retries with backoff, exhaustion ends as `failed`, crashed claim recovered, a second concurrent worker refused, processed events never re-run.
- Lifecycle: renewals and the expiry scheduler, updated/cancel/scheduled-cancel/past_due/paused/resumed, older-event protection, waiting then escalating for unactivated subscriptions, refunds, chargebacks, refund before activation, manual subscriptions untouched.
- End to end: real signed HTTP deliveries activate a verified payer; unverified payer waits then activates on verification; forged and unsigned calls change nothing; the browser result page never confirms a payment.
- Database: unique `subscription_id`, NULLs unlimited.

**Mutation check:** six safety rules were broken on purpose to confirm the tests notice (email check, amount check, checkout reference, stale-event guard, refund revocation guard, event claim). Two were first missed; those tests were strengthened and all six are now caught.

## 12. Regression Test Results

- Full suite: **808 passed, 4,678 assertions** (739 existing + 69 new). No pre-existing failures.
- Phase 4A webhook tests, manual subscription tests, expiry and notification tests, and existing checkout tests all pass unchanged.
- Laravel Pint: passes (it initially flagged import order in the two new test files; fixed).
- Tests use in-memory SQLite (`phpunit.xml`). Migration checks used the throwaway MySQL database and a scratch SQLite file; the application database was never touched.

## 13. Remaining Limitations

**Unverified**
- No real Paddle Sandbox event has been processed. Field names come from the installed SDK's entity classes and the fixtures follow them. Real payloads may differ in detail, for example the `payments[].status = captured` requirement.
- Tax handling is a documented assumption (both inclusive and exclusive totals accepted), not tested against real tax settings.
- Processing after the response depends on how the host flushes it. The scheduler covers any gap, but needs a working `schedule:run` cron on the server, which was not checked.

**Not built**
- Admin guards: admin cancel/renew/activate still work on Paddle-backed subscriptions (planned for 4D).
- No admin screen for events or checkouts in `needs_review`; they have to be found in the database.
- No notification email on automatic activation.
- Wider paid-access gate (verified email regardless of the config flag on all paid routes): Phase 4C.
- Billing page still shows the manual-activation text: Phase 4C.
- A reversed chargeback or refund does not restore access automatically; the event is flagged `needs_review` for a manual decision.
- Events for a subscription that is never activated escalate to `needs_review` after about a day, so a user who verifies much later could miss an earlier lifecycle event (a reconcile job in 4D would close this).

## 14. Phase 4C Dependencies

- Auto-login after registration, the package carried through registration, and the auto-continue checkout page.
- Unverified users able to reach checkout, Billing and the verification notice.
- Billing: resume button, Paddle script, Paddle-aware copy (instead of the manual-activation notice).
- Paid-access gate on all paid routes, independent of `AUTH_EMAIL_VERIFICATION`.
- Removing the public "Get Started" / "Create account" navigation links.
- Updating the existing tests that expect the old behaviour (unverified users cannot sign in or start checkout).
- Remove the checkout service's own "must be verified before checkout" rule.

---

*Stopped after Phase 4B. Phase 4C has not been started and needs explicit approval.*
