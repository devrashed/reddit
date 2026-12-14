# Paddle Phase 4B/4C — Post-Migration Verification & Sandbox Readiness Audit

Branch: `remaintask` · Environment: local development / Paddle Sandbox · Mode: **read-only audit** (no implementation changes)

## Final decision

### **NOT READY FOR SANDBOX E2E**

The migration is applied and verified, the code is ready and all tests pass. What is missing is configuration: the Paddle sandbox credentials and IDs are not in `.env`, and the package price mappings are not seeded.

Evidence tags: **[DB]** database query · **[CODE]** code or file inspection · **[TEST]** automated test · **[N/V]** not verified · **[REC]** recommendation only.

---

## 0. What was done in this phase

| # | Step | Mutating? |
|---|---|---|
| 1 | Read the Paddle config, `PaddleConfig`, the price seeder, `DatabaseSeeder`, the price lookup, the catalog verifier and the transaction builder | No |
| 2 | Checked which `PADDLE_*` variables exist in `.env` (set / empty / missing only; **values never printed**) and whether a config cache exists | No |
| 3 | Ran one read-only SQL script (session set to `READ ONLY`) for migration, schema, integrity, packages and price mappings; compared data checksums with the pre-migration values | No |
| 4 | Ran the test suite in groups, then in full, against sqlite `:memory:`; ran Pint in check mode | No (isolated DB) |

Not done (as required): no migration, seeder or rollback; no change to source, tests, migrations or `.env`; no checkout, payment, webhook or email; no commit or push; Phase 4D not started.

## 1. Migration verification

| Check | Result | Evidence |
|---|---|---|
| Migration `2026_12_12_100000_…` in history | ✅ recorded, batch 14; 0 pending migrations | [DB] |
| `payment_details` column | ✅ nullable; stored as `longtext` with `json_valid` check (MariaDB's JSON implementation) | [DB] |
| `checkouts_subscription_unique` | ✅ unique, single column `subscription_id` | [DB] |
| Foreign key `subscription_id → subscriptions.id` | ✅ present, `ON DELETE SET NULL` | [DB] |
| Duplicate non-null `subscription_id` / orphan references | ✅ 0 / 0 | [DB] |
| Existing records unchanged | ✅ `subscriptions` checksum `8b6fefa5…` and `users` checksum `14da9c7e…` equal the pre-migration values | [DB] |
| Paddle tables | `subscription_checkouts`, `paddle_webhook_events`, `billing_customers`, `subscription_payments`: 0 rows each | [DB] |

## 2. Sandbox configuration audit

**[CODE]** and **[DB]**; only presence of variables was checked.

- **All 16 `PADDLE_*` variables are missing from `.env`:**
  - sandbox: API key, client token, webhook secret, starter/lifetime product IDs, starter/lifetime price IDs (7);
  - live: the same seven;
  - plus `PADDLE_ENV` and `PADDLE_PROCESS_AFTER_RESPONSE`.
- The app's own config view agrees: every sandbox and live credential and ID reads as empty.
- `.env.example` documents all 15 variable names, so the names to use are known (`PADDLE_ENV`, `PADDLE_SANDBOX_API_KEY`, `PADDLE_SANDBOX_CLIENT_TOKEN`, `PADDLE_SANDBOX_WEBHOOK_SECRET`, `PADDLE_SANDBOX_PRODUCT_STARTER`, `PADDLE_SANDBOX_PRICE_STARTER`, `PADDLE_SANDBOX_PRODUCT_LIFETIME`, `PADDLE_SANDBOX_PRICE_LIFETIME`, and the matching `PADDLE_LIVE_*` set).
- **Sandbox and live are separated:**
  - `PADDLE_ENV` defaults to `sandbox`.
  - Checkout and the webhook secret both fail closed unless the environment is sandbox.
  - Price mappings are stored per environment in the database.
  - Live is entirely empty, so no live key is at risk.
- No config cache exists, so `.env` changes apply immediately.
- `PaddleConfig::assertValid()` is all-or-nothing. It needs the API key, client token and webhook secret, plus a product (`pro_…`) and a price (`pri_…`) for **both** starter and lifetime. If anything is missing, checkout is disabled for everyone and shows "temporarily unavailable".

## 3. Package price-mapping audit

- **Seeder logic [CODE]:** `PaddlePackagePriceSeeder` reads the product and price IDs from config for each environment, skips blank values, finds the package by slug, and runs an idempotent `updateOrCreate` keyed on package, provider and environment. The billing type comes from the package; the currency is hard-coded to USD.
- The seeder is also listed in `DatabaseSeeder`. A plain `db:seed` would run the admin and RBAC seeders too, so only this class should be run.
- **Active packages [DB]:** `starter` ($29.00, monthly, 30 days) and `lifetime` ($99.00, one-time). Both active.
- **`subscription_package_prices` has 0 rows [DB]**, so no active package has a mapping.
- Only the slugs `starter` and `lifetime` can be mapped through config. If an extra active package had no mapping, checkout would be disabled for all packages.
- The seeder was **not** run and no Paddle ID was invented.

## 4. Checkout readiness

**[CODE]** and **[TEST]**:
- Only active packages can be selected (register and checkout routes).
- The Paddle price is resolved on the server by package slug and environment; exactly one active mapping must exist.
- The checkout row stores a snapshot of the package (price and billing type) and the mapped Paddle IDs.
- The transaction sent to Paddle contains only the server-mapped price ID (quantity 1, USD) and server-built custom data. No client-supplied amount is used.
- At checkout time `PaddleCatalogVerifier` calls Paddle and rejects the checkout unless the price and product are active, the currency is USD, the amount equals the package price, monthly prices recur every 1 month, and the lifetime price has no billing cycle.
- Client-supplied price fields are ignored. Ownership checks and idempotent checkout reuse are intact (tested).
- **[N/V]** The live call to the Paddle API was not exercised; it needs the credentials.

## 5. Test verification

Run against sqlite `:memory:` (`phpunit.xml`), so the application database was not touched.

| Group | Result |
|---|---|
| 4B webhook ingestion | 20 passed (98 assertions) |
| 4B payment processing and activation | 46 passed (319) |
| 4B lifecycle (renewal, refund) | 18 passed (88) |
| 4B signed webhook end-to-end | 5 passed (26) |
| 4C registration and checkout workflow | 48 passed (272) |
| Checkout service, HTTP, price verification, mapping, cleanup | 61 passed (208) |
| Manual subscription regression | 84 passed (381) |
| **Full suite** | **858 passed, 4,972 assertions, 0 failures** |
| Pint | passed |

## 6. Remaining blockers

| # | Blocker | Type |
|---|---|---|
| B1 | No Paddle sandbox credentials in `.env` (7 variables) | Configuration |
| B2 | Sandbox catalog must match the database: Starter $29.00 USD monthly (every 1 month), Lifetime $99.00 USD one-time; products and prices active | Paddle dashboard |
| B3 | Price mappings not seeded (0 rows) | Data |
| B4 | No public webhook URL (`APP_URL` is `http://localhost:8000`; Paddle must reach `/webhooks/paddle`) | Environment |
| B5 | Real email delivery unconfirmed (`MAIL_MAILER=smtp`, not verified); the flow needs the verification link | Environment |

Not blockers: the migration, the code and the tests.

## 7. Exact manual steps before the Sandbox E2E test

1. **Paddle sandbox dashboard**
   - Create the two products and prices exactly as in B2.
   - Create a server-side API key and a client-side token (sandbox tokens start with `test_`).
   - Set a default payment link in the checkout settings (Paddle needs it before it returns a checkout URL). **[N/V]**: this comes from general Paddle knowledge and was not checked here.
2. **Public webhook URL**
   - Expose the app over HTTPS, for example with a tunnel.
   - Add a notification destination for `https://<tunnel>/webhooks/paddle` with these events: `transaction.completed`, `subscription.created`, `.activated`, `.updated`, `.canceled`, `.past_due`, `.paused`, `.resumed`, and `adjustment.created`, `adjustment.updated`.
3. **`.env`**
   - Add the seven `PADDLE_SANDBOX_*` values. The webhook secret comes from the notification destination.
   - Keep `PADDLE_ENV=sandbox` (or leave it unset) and leave every `PADDLE_LIVE_*` value empty.
4. **Seed only the mappings:** `php artisan db:seed --class=PaddlePackagePriceSeeder`. This writes to the database, so it was not run here. Confirm the backup `storage/backups/reddit_ideas_before_paddle_migration.sql` is still good first.
5. **Email:** configure a working SMTP account, or use the `log` mailer and read the verification link from the log. Use the same host in the browser as in `APP_URL` so signed links stay valid.
6. **Scheduler:** run `php artisan schedule:work` as the retry safety net. After-response webhook processing is already on by default.
7. Then follow the Sandbox steps in `docs/paddle-phase-4c-registration-checkout-report.md`.

## 8. Other known warnings (unchanged from the preflight audit)

- Stale "activated manually by an administrator" copy on the workspace and account pages.
- The README has no `schedule:run` cron instructions and does not mention the Paddle commands.
- On MariaDB the original plain FK index was kept next to the new unique index, so a future `down()` would add one redundant plain index (harmless).

## 9. Related reports

- `docs/paddle-phase-4b-4c-preflight-audit-report.md`
- `docs/paddle-phase-4b-database-backup-report.md`
- `docs/paddle-phase-4b-migration-execution-report.md`
- `docs/paddle-phase-4c-registration-checkout-report.md`

**Stopped here.** No E2E test and no Phase 4D were started. Awaiting your direction.
