# Paddle Phase 4C — Final Post-Dashboard Configuration Verification: Report

Date: 2026-12-12 (check run ~10:14 UTC) · Branch: `remaintask` · Environment: Paddle Sandbox only · Mode: strict read-only.
No secret value appears here; Paddle IDs are masked. `.env`, application source and the database were not modified. No migration, seeder, scheduler, payment or transaction was run, and no Paddle resource was created, changed or deleted. The only network calls were read-only GETs to the Paddle Sandbox API.

Owner-reported corrections under test: (1) Starter price $39 → $29/month; (2) all 11 webhook events enabled; (3) destination `https://uniquebizidea.com/webhooks/paddle`.

## 1. Overall decision: FAIL

Correction 2 is confirmed. Corrections 1 and 3 are **not** reflected in the Paddle Sandbox account that the configured credentials belong to.

## 2. Sandbox credentials

| Check | Result |
|---|---|
| `PADDLE_ENV` resolves to sandbox | PASS |
| No live credentials configured | PASS (0 live values set) |
| Starter product and price exist and match `.env` | PASS (price `pri_…gg6a`, product `pro_…7159`) |
| Lifetime product and price exist and match `.env` | PASS (price `pri_…npyz`, product `pro_…xn8r`) |
| Each price belongs to its configured product | PASS (both) |
| Price IDs distinct; product IDs distinct | PASS |

## 3. Starter package (Paddle API)

| Check | Result |
|---|---|
| Currency USD | PASS |
| Amount 2900 minor units | **FAIL** — actual 3900 ($39.00) |
| Billing interval 1 month | PASS |
| Price and product active | PASS |
| No trial | PASS |
| Price ID and product ID match `.env` | PASS |

The Starter price was last updated 2026-12-10 05:31 UTC; it has not been edited since. It is the only price under the Starter product, and it has no price overrides, so there is no $29 price to switch to.

## 4. Lifetime package (Paddle API)

All PASS: USD, 9900 minor units ($99.00), no billing cycle (one-time), active, no trial, price and product IDs match `.env`.

## 5. Webhook destination

One destination exists.

| Check | Result |
|---|---|
| Type is URL | PASS |
| Active | PASS |
| URL exactly `https://uniquebizidea.com/webhooks/paddle` | **FAIL** — actual URL is `https://uniquebizidea.com` (domain only, no path) |

A domain-only destination was explicitly not accepted as correct: deliveries would go to the site homepage, not the webhook route.

## 6. The 11 required events

All PASS; no extra events subscribed.

| # | Event | Result |
|---|---|---|
| 1 | `transaction.completed` | PASS |
| 2 | `subscription.created` | PASS |
| 3 | `subscription.updated` | PASS |
| 4 | `subscription.canceled` | PASS |
| 5 | `subscription.activated` | PASS |
| 6 | `subscription.trialing` | PASS |
| 7 | `subscription.past_due` | PASS |
| 8 | `subscription.paused` | PASS |
| 9 | `subscription.resumed` | PASS |
| 10 | `adjustment.created` | PASS |
| 11 | `adjustment.updated` | PASS |

In the previous run only 4 events were subscribed (7 missing), so this item was corrected. It also shows the owner is editing the correct destination in the correct account; the URL field is the one change that did not persist.

## 7. Webhook secret

Local `.env` secret equals the destination's secret: **PASS**. Compared in memory with `hash_equals`; neither value was printed.

## 8. Local database and configuration consistency

| Check | Result |
|---|---|
| Local Starter price $29.00, monthly | PASS |
| Local Lifetime price $99.00, one-time | PASS |
| Local Starter equals Paddle amount | **FAIL** ($29.00 vs $39.00) |
| Local Lifetime equals Paddle amount | PASS |
| `PaddleCatalogVerifier` accepts Starter | **FAIL** — "The selected package is not available for checkout." |
| `PaddleCatalogVerifier` accepts Lifetime | PASS |
| Package ↔ Price ID mapping | `.env` IDs correct for both packages; database mapping rows not seeded yet |

The verifier was run on unsaved in-memory models: no database writes. `subscription_package_prices`, `subscription_checkouts` and `paddle_webhook_events` are all at 0 rows. Local package prices were not changed.

## 9. Remaining blockers

1. Starter price in Paddle is still $39.00 on `pri_…gg6a`; it must be $29.00 monthly. The owner said not to create a new price, so the existing price should be edited and saved.
2. Webhook destination URL still lacks `/webhooks/paddle`.
3. Carried over from earlier audits (not re-checked in this run): the uploaded server appeared to run older code than this branch (its `/webhooks/paddle` and `/account/checkout/continue` returned 404); local `APP_URL` and `SESSION_SECURE_COOKIE` are not set for HTTPS; the scheduler is not running; the price seeder has not been run.

## 10. Exact next action

In the sandbox dashboard, edit and save:
1. Starter price `…gg6a` → USD 29.00 per month.
2. Destination URL → `https://uniquebizidea.com/webhooks/paddle`.

After each save, reload the page and confirm the new value shows. Then ask for a re-run of the read-only checks (about a minute, no other change needed). Events, secret and Lifetime are already correct. If the dashboard shows $29.00 on that same price and the API still returns $39.00, report it: that would point to a different cause and should be investigated before any change.

Work stopped here. No seeder, scheduler, payment or migration was run.
