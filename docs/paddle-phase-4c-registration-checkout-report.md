# Paddle Phase 4C — Registration, Package Selection & Automatic Checkout

Branch: `remaintask` · Environment: Paddle **Sandbox** only · Status: implemented and tested, **not committed, no migration executed**.

Legend used in this report: **Implemented** (code written) · **Automated-tested** (covered by the PHPUnit suite) · **Manually-tested** (exercised by a person in a browser) · **Unverified** (not exercised at all).

---

## 1. Implementation summary

Final workflow:

```
Pricing page → Select package → Register → Account created → Auto login
→ Automatic Paddle checkout → Email verification
→ Verified payment + verified email → Automatic activation (PaddleActivationService) → Paid dashboard access
```

- The pricing CTA links to `/register?plan=<slug>`. Only the package slug travels; price, currency and interval always come from the database.
- Registration creates the account, logs the user in, **never verifies the email**, sends the verification mail and redirects to `checkout.continue?plan=<slug>`.
- `checkout.continue` renders a page that opens Paddle checkout automatically through the **existing** `checkout.store` endpoint and `PaddleCheckoutService` (no second checkout implementation).
- Email verification is no longer required to *pay*. It is required to *activate*.
- `PaddleActivationService::activateIfReady()` stays the single place that creates a Subscription. It runs on the verified payment webhook and on the `Verified` event, in either order.
- Paid access is one rule in `SubscriptionAccessService`: active account + verified email + active subscription, independent of `AUTH_EMAIL_VERIFICATION`.

Nothing in registration, login, the billing page, the checkout page or the browser result page grants access or records a payment.

## 2. Files created

| File | Purpose |
|---|---|
| `resources/views/checkout/continue.blade.php` | Automatic checkout page (plan summary, verify-email hint, Paddle config, unavailable message) |
| `tests/Feature/Payments/PaddleRegistrationCheckoutWorkflowTest.php` | 48 new Phase 4C tests |
| `docs/paddle-phase-4c-registration-checkout-report.md` | This report |

## 3. Files modified

**Application**
- `app/Http/Controllers/Auth/RegisteredUserController.php` — plan resolution on GET, never auto-verify, mail failure tolerated, auto-login, redirect to checkout/billing, explicit `is_active => true`.
- `app/Http/Requests/Auth/RegisterRequest.php` — optional `plan` (active package slug only); non-string input rejected by validation.
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php` — unverified members may sign in and land on Billing.
- `app/Http/Controllers/Account/PaddleCheckoutController.php` — new `continue()` action; failure message updated; flash key fixed (`danger`, the only error key the alert component renders).
- `app/Http/Controllers/MemberBillingController.php` — builds the checkout panel state from the user's own records.
- `app/Http/Middleware/EnsureActiveSubscription.php` — unverified users are sent to Billing; JSON gets 403.
- `app/Services/Payments/Paddle/PaddleCheckoutService.php` — verified-email precondition removed; refuses a new checkout while a `paid`/`needs_review` checkout exists.
- `app/Services/Subscriptions/SubscriptionAccessService.php` and `SubscriptionAccess.php` — paid-access gate and `emailVerified` flag.
- `app/Services/Subscriptions/SubscriptionService.php` — manual request refused while a card checkout is live or paid.
- `app/Models/SubscriptionCheckout.php` — `blockingNewRequests` scope.

**Routes / views / JS**
- `routes/web.php` — new `checkout.continue`; `billing`, `checkout.store`, `checkout.result` now `auth` only.
- Views: `auth/register`, `auth/verify-email`, `member/billing`, `checkout/result`, `public/home`, `components/layouts/public`.
- `public/js/paddle-checkout.js` — `data-auto-start` support; manual-fallback wording removed.

**Existing tests updated (they encoded the old behaviour)** — `RegistrationTest`, `EmailVerificationTest`, `MemberVerificationLinkSecurityTest`, `MemberEmailVerificationEnforcementTest`, `LegacyAuthorizationTest`, `HomePageTest`, `PublicPricingIntegrationTest`, `UserDashboardTest`, `PaddleCheckoutHttpTest`, `PaddleCheckoutServiceTest`.

## 4. Registration and package-selection changes

- Pricing CTA (guests): `route('register', ['plan' => slug])`. Authenticated users get `checkout.continue?plan=<slug>` and still see "Request manual activation instead".
- `GET /register?plan=` — valid active slug → plan summary shown (name/price read from DB) with a hidden `plan` field. Unknown, inactive or array value → redirect to `/#pricing` with a warning. No `plan` → registration works as before (internal URLs unchanged).
- `POST /register` — `plan` is re-validated with `exists:subscription_packages,slug` + `is_active = true`. Extra fields (`price`, `amount`, `currency`, `interval`, `package_id`, `price_id`) are ignored.
- Existing rules kept: unique lower-cased email, password min 8 with letters and numbers, confirmation.
- Bug found by a new test and fixed: `plan[]=x` caused an "Array to string conversion" 500 in `prepareForValidation`.
- If the verification mail cannot be sent, the account is still created and the user is told to resend from Billing. Exception messages are not logged (they can contain addresses or links).
- Inactive-user handling is unchanged (global `EnsureUserIsActive`).

## 5. Automatic checkout changes

- `GET /account/checkout/continue?plan=<slug>` (auth, throttled 20/min) — display only. Redirects to Billing with a warning for a missing/unknown/inactive package, or when the user already has an active/upcoming/pending subscription or a `paid`/`needs_review` checkout. Admins go to the admin dashboard.
- The page auto-starts the existing `POST /account/checkout` (throttled 6/min). Server-side the service still does user lock → ownership → package validation → mapping lookup → catalog verification → idempotent reuse of a live checkout → Paddle transaction.
- Duplicate submissions reuse the same checkout row (tested).
- Closing the overlay shows "Checkout closed. No payment was confirmed." and re-enables the button; the checkout stays `created` until it expires (30 min). No fake "cancelled" record is written.
- Paddle not configured → "Online checkout is temporarily unavailable…" with no manual fallback and no scripts loaded.
- `PaddleCheckoutService::start` now also rejects a new checkout when a `paid` (message: verify your email) or `needs_review` checkout exists.
- The browser result page remains display-only; its copy no longer mentions manual activation.

## 6. Billing page changes

The hard-coded "Manual activation — no payment gateway is connected." text is gone. Everything is read from the user's own records (never another user's).

| State | Trigger | Shown |
|---|---|---|
| A. No plan | no subscription, no relevant checkout | "No plan selected" + link to pricing |
| B. Pending | own `processing`/`created` checkout, not expired | "Checkout in progress" + **Resume checkout** |
| C. Retry | own `failed`/`expired` checkout, or `created` past expiry | "Payment not completed" + **Try checkout again** (or "Choose a plan" if the package is inactive) |
| D. Verify | `paid` checkout, email unverified | "Payment received — verify your email" + resend button |
| D′. Finalising | `paid`, email verified | "Payment received… finalising" |
| D″. Review | `needs_review` | "Payment under review" |
| E. Active | active subscription | plan, dates, remaining days; provider-aware note (Paddle vs admin-activated) |
| F. Expired/cancelled | other subscription state | real state shown; stale `completed` checkout does not create a panel |

An "email not verified" banner with a resend form shows for any unverified member. Resume authorisation is implicit: the URL carries only a package slug and the service re-checks ownership on every request.

## 7. Email verification changes

- Registration no longer auto-verifies, even with `AUTH_EMAIL_VERIFICATION=false`.
- Signed links, throttling (`verification.verify` 6/min, `verification.send` 3/min) and the `Verified` → `ActivatePaidCheckoutAfterEmailVerification` listener are unchanged. No activation logic was added to controllers.
- The verify-email notice now links to Billing.

## 8. Paid-access gate

`SubscriptionAccessService::for()` computes `hasAccess = current subscription && verified email && is_active`, exposes `emailVerified`, and returns a "Verify your email…" message when a subscription exists but the email is unverified. It is independent of `AUTH_EMAIL_VERIFICATION`.

It is consumed by `EnsureActiveSubscription` (workspace, opportunity detail) and by the dashboard feed (`opportunities` is null without access). Billing, checkout and verification pages are intentionally reachable for unverified users. Other member pages keep the existing flag-dependent `member.verified` middleware.

## 9. Manual-subscription compatibility

- Manual request/approve/cancel flows and admin workflows are unchanged; historical manual subscriptions are not touched.
- A manual request is refused (validation error) while the user has a live, `paid` or `needs_review` card checkout; it works again after the checkout fails or expires.
- A card checkout is refused while a manual subscription is pending/active (existing `canRequestNew` rule).
- Paddle failures never fall back to a manual request automatically.

## 10. New migrations

**None** in Phase 4C.

## 11. Pending migrations

From read-only `php artisan migrate:status --pending`:

| Migration | Phase | Effect |
|---|---|---|
| `2026_12_12_100000_add_payment_details_and_unique_subscription_to_subscription_checkouts_table` | 4B | Adds nullable JSON `payment_details` and unique index `checkouts_subscription_unique` on `subscription_checkouts.subscription_id`. `down()` re-adds a plain FK index before dropping the unique index and column (verified on a throwaway MySQL DB in 4B). |

Data-loss risk on `up()`: none. Rollback removes only `payment_details` data. It is MySQL/MariaDB compatible. The unique index fails only if two checkouts already share one `subscription_id` (none are expected, since activation was not live before).

## 12. Migration confirmation

I did **not** run `migrate`, `migrate:fresh`, `migrate:rollback` or `migrate:refresh`, and did not modify or reset the application database. The only database-adjacent command was the read-only `migrate:status --pending`. Tests use in-memory sqlite.

## 13. Test results

| | Before 4C | After 4C |
|---|---|---|
| Tests | 808 | **858** |
| Assertions | 4,678 | **4,972** |
| Failures | 0 | 0 |

- 48 new tests in `PaddleRegistrationCheckoutWorkflowTest`, covering: pricing CTAs and inactive packages; register page plan handling; registration (login, unverified, mail sent, server-side plan revalidation, ignored client price fields, duplicate email/weak password, mail failure, flag off); checkout page (auth, auto-start, unknown/inactive package, Paddle unavailable, blocked states, inactive user, admin); one-checkout-per-flow and duplicate submit; result page variants; payment→verify and verify→payment activation (exactly once); verification without payment; login/billing never activating; all billing states and cross-user isolation; paid-access matrix with the flag on and off; consistent gating on workspace/opportunity/dashboard (HTML and JSON); manual compatibility both directions; public navigation; internal registration URLs.
- 16 existing tests were rewritten because the old behaviour was intentionally replaced (details in section 3); a few small tests were added alongside them (billing reachable while unverified, workspace locked when flag off, inactive checkout rejection).
- Mutation checks (rule removed → tests fail): verified-email requirement (4 failures), paid-checkout guard in the checkout service (1), manual-vs-card guard (2). Files restored afterwards; suite green.

## 14. Pint

`vendor/bin/pint` fixed formatting in two files; `pint --test` now **passes**.

## 15. Behaviour changes to be aware of

1. With `AUTH_EMAIL_VERIFICATION` on, unverified members can now **sign in** (landing on Billing). Previously they were logged out. Paid features and (flag on) other member pages stay locked.
2. Existing users with an active **manual** subscription but a null `email_verified_at` lose paid access, because the rule is now unconditional. Users registered while the flag was off were auto-verified, so only legacy accounts are affected. Check with: users who have an active subscription and `email_verified_at IS NULL` before deploying.
3. Registration now always sends a verification email, including with the flag off.
4. The `error` flash key used by the old checkout failure path was never displayed; it now uses `danger`.

## 16. Remaining limitations

- An abandoned checkout stays `created` for up to 30 minutes; during that window a manual request is blocked and Billing shows Resume.
- The account page (`account/status.blade.php`) keeps its own Paddle button and manual-request form as an alternate entry.
- `resources/views/welcome.blade.php` still contains a register link, but no route renders it.
- No reminder email for paid-but-unverified customers and no admin UI for `needs_review` payments.

## 17. Not implemented (out of scope)

Phase 4D, live mode, production environment changes, Paddle Dashboard changes, real payments, Cashier/other gateways, SDK replacement, deletion of historical data.

## 18. Manual testing steps (sandbox)

1. After you approve it, apply the pending 4B migration in your local/staging database.
2. Open the pricing page → click a plan → register page shows "Selected plan".
3. Register → you land on "Complete your payment" and the overlay opens.
4. Pay with a Paddle sandbox test card; the result page says it is waiting for confirmation.
5. Billing shows "Payment received — verify your email"; the resend button works.
6. Click the email link → subscription becomes active and the workspace opens.
7. Repeat with verification **before** payment.
8. Repeat closing the overlay: Billing shows **Resume checkout**; resume reuses the same checkout.
9. With `AUTH_EMAIL_VERIFICATION=false` confirm an unverified user still cannot open the workspace.
10. With the Paddle token blank, confirm the "temporarily unavailable" message and no manual fallback.

## 19. Phase 4D recommendations

- Admin screen for `needs_review` and long-stuck `paid` checkouts.
- Reminder email when a payment is confirmed but the email is still unverified.
- Remove or reduce the duplicate entry points on the account page.
- Optional: mark abandoned `created` checkouts `expired` from the scheduler so the manual-request block clears sooner.
- Run a full sandbox end-to-end pass in a browser (overlay, webhooks via a tunnel).

## Verification status

| Status | Items |
|---|---|
| **Implemented** | All sections above |
| **Automated-tested** | All server-side behaviour (858 tests passing, mutation-checked on three key rules) |
| **Manually-tested** | Nothing — no browser or sandbox payment was run |
| **Unverified** | Real Paddle.js overlay and auto-open, real verification emails, the pending migration on the real MySQL database, the legacy-user impact in item 15.2 |

**Awaiting your explicit approval** before any migration is executed or anything is committed or pushed.
