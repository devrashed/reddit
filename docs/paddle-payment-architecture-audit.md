# Reddit Opportunity Radar – Complete Paddle Payment Architecture Audit

**Type:** Strict read-only audit (no files, database, env or Paddle state were changed)
**Scope:** Laravel 12 / PHP 8.2+ / MySQL – Paddle Sandbox via `paddlehq/paddle-php-sdk`
**Branch audited:** `remaintask` (HEAD `eee149d` "paddle half done")
**Legend:** **[V]** = verified in code · **[A]** = assumption / not checkable from the repo

> Note: the project does **not** use Laravel Cashier Paddle. `composer.json` contains only `paddlehq/paddle-php-sdk ^1.21` **[V]**. Plans must not rely on Cashier's Billable/webhook features.

## Approved target workflow (unchanged)

Pricing → Select Package → Registration → Account Created → Automatic Paddle Checkout → Email Verification → (Verified Payment + Verified Email) → Automatic Subscription Activation → Full Paid Dashboard Access.

Packages: Starter $29/month, Lifetime $99 one-time. Rules 1–9 from the brief apply (no public Signup nav, resume checkout from Billing, browser callbacks never activate, only verified Paddle events confirm payment, both payment and email verification mandatory, manual subscriptions reviewed before change).

---

## 1. Executive Summary

- **Phase 3 only covers starting a checkout.** There is no webhook route, controller or processor **[V]**. `PaddleWebhookEvent` and its table exist but nothing writes to them. Paddle payments are therefore never confirmed and no subscription is ever created from a payment.
- **Guest package selection is lost at registration.** The guest pricing CTA is a plain `route('register')` link; the register form and `RegisteredUserController` have no package field **[V]**. The Paddle button and `paddle-checkout.js` render only for authenticated users **[V]**.
- **Email verification is enforced before checkout at four independent layers** (see §3), contradicting the approved workflow.
- **The Billing page always shows "Manual activation — no payment gateway is connected"** when a subscription exists, regardless of Paddle availability, and has no checkout/resume control **[V]**.
- **Existing database structure is almost sufficient.** No new tables; one recommended index migration (§7, §12).
- **Do not ship the register→checkout flow before webhook + activation exist**, otherwise users would pay and receive nothing.

## 2. Current Architecture

| Area | Findings [V] |
|---|---|
| Pricing | `HomeController` → `public/home.blade.php`; packages from `SubscriptionPackage::active()`; `PaddleCheckoutAvailability::resolve()` decides whether the Paddle button shows. |
| Register / login | `RegisteredUserController`, `RegisterRequest`, single `auth/register.blade.php` with Sign Up / Login tabs. `AuthenticatedSessionController::storeMember` for members. |
| Email verification | `User implements MustVerifyEmail`; `config('auth.email_verification')` defaults **true**; `member.verified` = `EnsureMemberEmailIsVerified`; `VerifyEmailController` accepts signed links from guests. |
| Checkout | `POST account/checkout` → `PaddleCheckoutController::store` → `PaddleCheckoutService::start` (user row lock, 30-min TTL, reuse of existing checkout) → `PaddleCatalogVerifier` → `PaddlePaymentService::findOrCreateCustomer` / `createTransaction`. Browser opens overlay with server `transaction_id`. `checkout.result` is display-only. |
| Config | `PaddleConfig` / `PaddleClientFactory`; everything hard-restricted to sandbox via `assertSandbox()`. |
| Data | `billing_customers`, `subscription_package_prices`, `subscription_checkouts`, `subscription_payments`, `paddle_adjustments`, `paddle_webhook_events`; `subscriptions` has provider columns, `payment_provider` default `'manual'`. |
| Manual flow | `AccountSubscriptionController::store` → `SubscriptionService::request` (pending); admin `activate/reject/cancel/renew`. Admin controller/views have no Paddle awareness. |
| Access gate | `SubscriptionAccessService::for()` is the single source of truth. `subscription.active` middleware is used on only two routes (`dashboard/opportunities/{post}`, `workspace`); dashboard checks `hasAccess` inline. |
| Scheduler | `subscriptions:expire-overdue` (hourly), expiry reminders, `member-exports:cleanup`, `paddle:cleanup-checkouts` (expires only `processing` rows). |

## 3. Root Causes of the Registration-to-Checkout Problem

1. **No package carrier.** Guest CTA is `route('register')` with no parameter (`home.blade.php:185`); the register form and controller cannot receive or store a selection.
2. **No auto-continue.** After registration the user is not logged in when verification is on; they are redirected to the Login tab (`RegisteredUserController.php:36`). Login then lands on the dashboard, not checkout. Nothing starts checkout, and Paddle JS loads only for `@auth`.
3. **Verification enforced at four layers before checkout:**
   - Registration does not log the user in.
   - The login controller logs unverified members out again (`AuthenticatedSessionController.php:66-80`).
   - `checkout.store`, `checkout.result` and `billing` routes carry `member.verified`.
   - `PaddleCheckoutService::start` rejects unverified users inside its transaction (and a test asserts this).
   This is design, not a bug: Phase 3 treated verification as a precondition to payment; the final workflow reverses that.
4. **Billing shows manual activation.** `billing.blade.php` hard-codes the manual notice; it is not conditioned on `payment_provider` or Paddle availability; the empty state links to the account page; no Paddle script, config div or resume path on Billing.
5. **Public nav contradicts rule 1.** `components/layouts/public.blade.php:69` ("Get Started") and `:133` ("Create account") are public signup links.

## 4. Existing Phase 3 Implementation Assessment

**Solid [V]**
- Server-side price mapping and catalog verification (amount, currency, interval, status).
- User-row locking, duplicate/reuse logic, sandbox-only guard.
- Environment-separated credentials and mappings.
- Result page never activates access (test-asserted).
- Encrypted webhook payload storage.

**Gaps / bugs**
- Nothing consumes `paddle_webhook_events` and no checkout can reach a paid state.
- `findOrCreateCustomer` has no fallback when Paddle already has a customer with that email. **[A]** Paddle returns a 409 conflict, so checkout fails with "could not prepare your billing profile" (e.g. after a local user deletion cascaded `billing_customers`). Fix: look up by email.
- `start()` expires a `created` checkout after the 30-minute TTL and issues a new transaction; the old Paddle transaction may still be paid → double-payment risk. Webhook correlation must use the transaction id regardless of local status.
- A manual `pending` request blocks Paddle (`canRequestNew` false) but not the reverse: `SubscriptionService::request` ignores open checkouts, so a user can hold a live checkout and a manual request simultaneously.

**Live-server availability (Q4) — not verifiable from the repo [A]**
- Local `.env` has **zero `PADDLE_*` lines** **[V]** → checkout is silently disabled locally.
- `resolve()` swallows every `PaddleConfigurationException` and returns `enabled=false`. Any of these silently flips the UI to manual:
  - `PADDLE_ENV=live` (blocked by `assertSandbox` by design)
  - missing sandbox API key / client token / webhook secret
  - product/price IDs not prefixed `pro_` / `pri_`
  - **no `subscription_package_prices` rows** (`PaddlePackagePriceSeeder` copies from config, so it must run *after* env is set)
  - packages not slugged `starter` / `lifetime`, or inactive
- Check on the server with a read-only `tinker` dump of `resolve()`; not done here.

## 5. Missing Functionality

1. Webhook endpoint: raw-body `Paddle-Signature` verification, timestamp tolerance (`webhook_tolerance_seconds` already in config), CSRF exemption, no session middleware.
2. Event processor for `transaction.completed` (first purchase and renewals), `subscription.created/updated/canceled/past_due/paused/resumed`, `adjustment.created/updated` (refund/chargeback revokes access). Lifetime is a one-time price → no `subscription.*` events.
3. Paid state on checkouts and one idempotent `activateIfReady()` service.
4. Package carry-through, auto-login after registration, auto-continue checkout page.
5. `Verified` event listener — **the app has no listeners at all**; `VerifyEmailController` only fires the event.
6. Billing: resume button, Paddle script, provider-aware copy.
7. Retry/reconcile jobs (reprocess failed events; poll Paddle for `created` checkouts). `attempts` / `next_attempt_at` already exist.
8. Admin guards for Paddle-backed subscriptions (admin cancel/renew/activate currently work on any row).
9. Maintaining `expires_at` for Paddle rows. **If it is not kept at `current_period_end` (+ grace), the hourly `expire-overdue` cron expires paying monthly customers.**

## 6. Security Risks

| # | Risk | Severity |
|---|---|---|
| 1 | Webhook not implemented. When built: signature, replay tolerance, CSRF exemption, raw body, per-environment secrets. | Build requirement |
| 2 | Validate every event against the local checkout: `custom_data.checkout_id`, `user_id`, item `price_id`, currency, total ≥ expected, customer id. Never trust the browser callback (current JS only redirects — correct). | High if skipped |
| 3 | `AUTH_EMAIL_VERIFICATION=false` disables every verification gate (registration, login, middleware); rule 8 ("both mandatory") is then false. The paid-access gate must require a verified email regardless of the flag. | High |
| 4 | Auto-login before verification enables pre-registration with a victim's email. Mitigation: unverified accounts get no paid access; regenerate session on verification. | Low–Medium |
| 5 | Races between webhook, `Verified` event and user return. Needs row locks and a **unique index on `subscription_checkouts.subscription_id`** (not unique today). `subscription_payments` is already unique per transaction. | Medium |
| 6 | Superseded transaction paid late → second payment. Handle as "already active → `needs_review` / manual refund"; never create a second subscription. | Medium |
| 7 | Admin actions on Paddle-backed rows can desync local access from billing; cancel should go through the Paddle API. | Medium |
| 8 | Thin paid-route gating (2 middleware uses + inline dashboard check); `EnsureActiveSubscription` redirects guests to the admin `login` route. | Low |

**Already sound [V]:** client sends only `package_id`; price/product/amount come from server mappings re-verified against Paddle; 6/min throttle; result-page `status` query whitelisted; webhook payloads encrypted at rest.

## 7. Database and Data Flow Analysis

**No new tables are required.**

- `subscription_checkouts` is the carrier (user, package, snapshot, transaction id, status, `subscription_id`); it survives logout, registration and verification. Selected package = latest unpaid checkout row (including `failed`/`expired`). Before registration the slug lives in the **session** only.
- `users.email_verified_at` = email fact. `subscription_checkouts.status` + `completed_at` = payment fact. Activation is a pure function of both.
- **Constraint:** `subscription_payments.subscription_id` is NOT NULL (restrict) — a payment row cannot exist before a subscription row.
- **Two designs for "paid but not yet verified":**
  - **(B′, recommended):** on valid `transaction.completed`, lock the checkout and mark it `paid`. When the email is also verified, create `Subscription` (active, `payment_provider='paddle'`, provider ids, period dates) and `SubscriptionPayment` together, reading payment details from the stored encrypted webhook payload. No duplicate record; manual admin queue untouched.
  - **(A):** create a `pending` subscription at webhook time. Simpler payment record, but pollutes the manual approval queue and exposes manual cancel/activate paths → needs `payment_provider` guards everywhere.
- Checkout `status` is a free varchar; proposed additions: `paid`, `completed`, `needs_review` (existing: `processing`, `created`, `failed`, `expired`).
- Manual compatibility: all existing rows default to `payment_provider='manual'` and are untouched; branch views and admin actions on that column.

## 8. Recommended Target Architecture

```
Pricing (guest) → /register?package=<slug>   (slug validated vs active packages → session)
Register → create user → Auth::login (unverified) → send verification mail
        → redirect to GET checkout/continue
continue → PaddleCheckoutService::start (verification no longer a precondition) → Paddle overlay
Paddle webhook (signed) → store event (unique id) → process:
        transaction.completed (validated vs checkout) → checkout = paid
        → ActivationService::activateIfReady(checkout)   [lock checkout + user]
Verified event → listener → same activateIfReady()
activateIfReady: requires checkout.paid AND user verified AND no other active sub
        → create Subscription(paddle) + SubscriptionPayment; checkout = completed(subscription_id)
Billing: "Resume checkout" for an open checkout, or "Payment received — verify your email"
Gate: paid features require active subscription AND verified email (independent of config flag)
```

| Question | Answer |
|---|---|
| Q5 package survives register + verification | Session before registration; checkout row afterwards. |
| Q6 resume abandoned checkout | Billing "Resume checkout" re-posts the stored package; `start()` reuses a `created` row within TTL; after TTL a new transaction is issued and late payment on the old one is still correlated by transaction id. |
| Q7 duplicate requests | Keep user lock + reuse; add "paid checkout exists" to `canRequestNew`; add "no open Paddle checkout" guard to manual `request()`. |
| Q8 webhook sync | Event-id idempotency; order by `occurred_at` vs `last_provider_event_at`; retries via `next_attempt_at`; reconcile command as safety net. |
| Q9 independence | Either fact may arrive first; each completion calls the same `activateIfReady()`. |
| Q10 idempotent activation | One locked method + unique `subscription_id` on checkouts + existing unique payment key. |
| Q11 manual compatibility | Keep manual rows/admin flows scoped to `payment_provider='manual'`; manual request remains only as fallback when Paddle is disabled (needs decision). |
| Q12 unauthorized access | Central gate in `SubscriptionAccessService` requires verified email; `subscription.active` on every paid route. |

## 9. Phased Implementation Plan

1. **4A – Webhook ingestion only:** route, signature verification, event storage, idempotent no-op processor. No activation. Signed-fixture tests.
2. **4B – Activation core:** checkout `paid` state, `ActivationService::activateIfReady`, `Verified` listener, `transaction.completed` handler, unique index, lifecycle handlers (renewal, cancel, past_due, refund); keep `expires_at` = period end + grace.
3. **4C – Flow & auth:** remove "Get Started"/"Create account" nav links; package param + session; auto-login after registration; checkout-continue page; let unverified users reach Billing/checkout/verification notice (split `member.auth` vs `member.verified`); login controller allows unverified members into that limited area; Verified redirect; Billing resume button and provider-aware copy; paid gate independent of the config flag.
4. **4D – Safety nets & ops:** reconcile command, failed-event retry, longer-lived `created` cleanup (mark abandoned, never delete), admin guards for Paddle rows.
5. **4E – Go-live checklist:** live env, Paddle dashboard configuration, deliberate relaxation of the sandbox guard (only with approval).

## 10. Required Files to Modify

**New:** `Webhooks/PaddleWebhookController`, `PaddleWebhookProcessor`, `PaddleActivationService`, `ActivatePaidSubscriptionOnVerification` listener, checkout-continue page + view, reconcile command.

**Modify:** `routes/web.php`, `bootstrap/app.php` (CSRF exemption, middleware aliases), `routes/console.php`, `RegisteredUserController`, `RegisterRequest` (or session middleware), `AuthenticatedSessionController`, `VerifyEmailController`, `EnsureMemberEmailIsVerified`, `EnsureActiveSubscription`, `PaddleCheckoutService`, `PaddleCheckoutController`, `PaddlePaymentService` (customer lookup by email), `SubscriptionAccessService`, `SubscriptionService` (guard in `request()`), `Admin/SubscriptionController`, `CleanupPaddleCheckouts` + `expireAbandonedCheckouts`, `HomeController`, `AccountStatusController`, `MemberBillingController`, `home.blade.php`, `register.blade.php`, `billing.blade.php`, `account/status.blade.php`, `checkout/result.blade.php`, `components/layouts/public.blade.php`, `public/js/paddle-checkout.js`, `Subscription` model.

## 11. Required New Tests

- **Webhook:** valid/invalid signature, stale timestamp, duplicate event id, unknown event, wrong price/currency/customer/user, wrong environment, malformed payload, CSRF-exempt raw body.
- **Activation:** paid→verified, verified→paid, simultaneous; double webhook; webhook vs `Verified` race; payment before verification grants no access; second active subscription refused (`needs_review`); late payment on a superseded transaction.
- **Lifecycle:** renewal extends `expires_at` and cron does not expire a paying user; cancel, past_due, refund, out-of-order events.
- **Flow:** pricing→register keeps package; register auto-logs in; invalid/inactive package ignored; unverified user reaches checkout/Billing but not dashboard/workspace; cancel + resume checkout; login-after-cancel resume; browser callback never activates; Billing copy differs for Paddle vs manual rows.
- **Manual compatibility:** existing manual subscription still works; admin guards apply to Paddle rows only; manual request blocked while a checkout is open.
- **Gate:** access requires verified email even with `AUTH_EMAIL_VERIFICATION=false`.
- **Existing tests to update [A – names only were read]:** `RegistrationTest::test_new_users_must_verify_their_email_before_they_can_sign_in`, `EmailVerificationTest::test_unverified_members_cannot_sign_in`, `PaddleCheckoutHttpTest::test_unverified_member_cannot_initiate_checkout`, `PaddleCheckoutServiceTest::test_unverified_user_is_rejected_by_the_service`, `MemberEmailVerificationEnforcementTest`, nav assertions in `HomePageTest` / `PublicPricingIntegrationTest`.

## 12. Migration Requirements

- No new tables.
- **Recommended:** unique index on `subscription_checkouts.subscription_id` (MySQL permits multiple NULLs).
- Optional: index on `subscription_checkouts(status, expires_at)` for cleanup.
- No new columns for design (B′). No backfill needed (`payment_provider='manual'` default).

## 13. Dependencies and Blockers

**Decisions needed**
1. Approve design (B′) or (A) for "paid but unverified".
2. Keep "request manual activation" as a fallback when Paddle is unavailable, or remove it from the new flow? (Existing manual subscriptions stay either way.)
3. May `AUTH_EMAIL_VERIFICATION` be off in production? Recommendation: the paid gate ignores the flag.

**Unverifiable server facts [A]**
- Live `.env` values; whether `PaddlePackagePriceSeeder` has run.
- Whether cron runs `schedule:run`.
- Whether a queue worker exists (if not, process webhooks inline and treat the stored event as the retry record).
- Whether the webhook URL is publicly reachable over HTTPS.

**Paddle dashboard [A]:** notification destination + webhook secret; default payment link domain (the non-JSON `redirect()->away` path depends on it); sandbox products/prices matching seeded mappings.

**Test baseline:** the suite was not run during the audit. The 719 tests / 4,147 assertions figure is from the previous baseline. `phpunit.xml` uses in-memory SQLite, so tests are safe to run later.

---

*Audit stopped after delivering this report. No implementation started; awaiting explicit approval and the three decisions above.*
