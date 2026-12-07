# Future Payment Gateway Integration

No payment gateway is implemented. The current subscription system is intentionally split so a gateway can
be added later without rewriting activation, expiry, or access control.

## Current boundaries

- `subscription_packages` is the single source for package name, price, billing type, duration, features,
  active state, and display order.
- `SubscriptionService` owns the subscription lifecycle:
  - `request()` creates a pending request only.
  - `activate()` applies an activation date and calculates expiry.
  - `renew()`, `reject()`, `cancel()`, `expireOverdue()`, and `expireOverdueForUser()` are reusable.
- `SubscriptionPackage::expiresAtFrom()` is the single expiry calculation. Starter uses its stored
  30-day duration; Lifetime keeps `expires_at` null.
- `SubscriptionAccessService` is the single access decision for member dashboards and protected routes.
- Statuses are `pending`, `active`, `expired`, `cancelled`, and `rejected`.

## Recommended integration path

1. Add a separate checkout/payment record and a gateway adapter. Do not put gateway credentials or
   payment logic inside the package or subscription models.
2. Read the amount and billing type from the selected `SubscriptionPackage`. If a future gateway needs
   multi-currency support, add a package currency column and update `formattedPrice()` rather than
   duplicating amounts in controllers or views.
3. Keep the subscription request pending while checkout is incomplete. Selecting or paying through a
   gateway must not set `active` until the provider's webhook or server-side verification succeeds.
4. After verified payment, reuse the existing activation path. If automated activation needs a dedicated
   service method, have it delegate to the same expiry calculation and status transition instead of
   duplicating them.
5. Preserve the current manual admin activation path for cash, bank transfer, or offline approval.
6. Add notifications or audit events as listeners around activation if needed; keep them outside the core
   subscription state machine.

## Guardrails

- Never mark a subscription paid from a browser redirect alone.
- Verify webhook signatures and amounts server-side.
- Do not store card data in this application.
- Keep admin notes and manual payment confirmation available for offline payments.
- Do not scatter subscription status or expiry checks outside the shared services.
