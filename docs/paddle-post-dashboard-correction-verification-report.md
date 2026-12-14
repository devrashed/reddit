# Paddle Phase 4C — Post-Dashboard Correction Verification: Report

Date: 2026-12-12 · Branch: `remaintask` · Environment: Paddle Sandbox only · Mode: strict read-only.
No secret value appears here; Paddle IDs are masked. `.env`, application source and the database were not modified. No migration, seeder, scheduler, payment or transaction was run, and no Paddle resource was created or changed. The only network calls were read-only GETs to the Paddle Sandbox API.

## 1. Decision: FAIL

The Paddle Sandbox API still returns the old state. None of the three owner-confirmed corrections (Starter price, webhook URL, 11 events) is reflected in the account that the credentials in `.env` belong to.

Owner-confirmed (not independently verified): Starter price is $29/month; destination is `https://uniquebizidea.com/webhooks/paddle`; all 11 events updated. The API evidence below contradicts all three.

## 2. Results

| # | Check | Result | Evidence |
|---|---|---|---|
| 1 | Read-only Sandbox API access | PASS | Prices, products and notification settings were readable with the configured key. |
| 2 | Starter: USD 29.00, monthly, active | **FAIL** | Price is **USD 39.00** (3900 minor units), every 1 month, active, no trial. |
| 3 | Lifetime: USD 99.00, one-time, active | PASS | USD 99.00 (9900), no billing cycle, active, no trial. |
| 4 | Both price IDs match local `.env` | PASS | Configured IDs exist in Paddle and belong to their configured products: Starter `pri_…gg6a` under `pro_…7159`; Lifetime `pri_…npyz` under `pro_…xn8r`. Price IDs and product IDs are distinct. |
| 5 | Webhook URL exactly `https://uniquebizidea.com/webhooks/paddle` | **FAIL** | One destination (active, type URL) with URL `https://uniquebizidea.com` — no `/webhooks/paddle` path. |
| 6 | All 11 events subscribed | **FAIL** | 4 of 11 subscribed: `transaction.completed`, `subscription.created`, `subscription.updated`, `subscription.canceled`. Missing (7): `subscription.activated`, `.trialing`, `.past_due`, `.paused`, `.resumed`, `adjustment.created`, `adjustment.updated`. |
| 7 | Webhook secret matches local secret | PASS | Compared in memory; nothing printed. |
| 8 | `PADDLE_ENV=sandbox` | PASS | Resolved config = sandbox. |
| 9 | Live credentials unset | PASS | No live value set; no sandbox value duplicated into live. |
| 10 | Local DB package prices match Paddle | **FAIL (Starter)** | Local Starter $29.00 vs Paddle $39.00. Lifetime $99.00 matches. |

Local credentials: 7/7 sandbox values configured with correct prefixes (`test_`, `pro_`, `pri_`).

## 3. Evidence that the edits did not reach this account

- The Starter product has exactly **one** price, the configured one ($39). There is no $29 price to switch to; no price overrides exist.
- Last-updated timestamps: Starter price 2026-12-10 05:31 UTC; Starter product 2026-12-10 05:29 UTC; Lifetime price 2026-12-10 05:33 UTC. The check ran 2026-12-12 ~09:58 UTC, so nothing was edited in the last two days.
- Only one webhook destination exists, with the same URL and the same 4 events as in the previous run. No second destination was created.
- Three consecutive runs (previous audit and this one) returned identical results.

## 4. Likely causes (not verified)

The product and price IDs in `.env` exist in this account, so the edits were probably made in a different Paddle account or environment (for example Live or another seller account), on a different product or destination, or were not saved. This cannot be determined from the API.

## 5. Local Starter price

Local Starter stays $29.00 and was not changed. Since the owner stated the Paddle price must not be changed or recreated by this verification, the local value is not at fault; the Paddle-side price (or the owner's dashboard view) is what disagrees. `PaddleCatalogVerifier` requires the Paddle amount to equal the local price in cents, so Starter checkout would be refused until they match.

## 6. Exact next action

In the **sandbox** dashboard (`sandbox-vendors.paddle.com`), confirm and save:
1. Catalog → Products → the Starter product ending `…7159` → the price ending `…gg6a` shows USD 29.00 per month.
2. Developer Tools → Notifications → the single destination URL ends in `/webhooks/paddle` and all 11 events are ticked.
3. The account holding this product and price is the one that issued the API key currently in `.env`.

Then re-run the read-only checks (about a minute). If the dashboard really shows $29 on the price ending `…gg6a`, report that, because it would point to a different cause and should be investigated before any change is suggested.

Work stopped here. No seeder, scheduler, payment or migration was run.
