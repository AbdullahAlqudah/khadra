# KHADRA Marketplace Commercial Workflow

## Business Model

KHADRA uses a hybrid commercial model.

Existing platform sales, third-party seller operations,
commission rules and founding partner benefits must
remain consistent with the approved business model.

Founding partner fee waivers must be enforced by
server-side commercial policies, not frontend calculations.

## Customer Journey

1. Browse products.
2. Select an eligible seller listing.
3. Add the listing to the cart.
4. Review quantity and product subtotal.
5. Create an order using an idempotency key.
6. Validate pricing and inventory on the server.
7. Reserve stock.
8. Complete payment when an eligible gateway is available.
9. Complete fulfillment and delivery.
10. Request returns where eligible.
11. Process refunds and seller settlements.

## Financial Rules

- Monetary values use integer minor currency units.
- Currency precision is taken from the existing currency data.
- Different currencies are never silently added together.
- Missing prices are not treated as zero.
- Quantities must respect the existing application limits.
- Integer overflow must not produce a valid subtotal.
- The displayed cart subtotal is not an authoritative invoice.
- Tax, shipping and discount values must not be fabricated.
- Backend pricing remains authoritative.

## Checkout Integrity

- Duplicate local checkout submissions are blocked.
- Existing idempotency keys are retained after ambiguous failures.
- Cart editing is restricted during unresolved checkout attempts.
- Explicit validation failures refresh cart and offer data.
- Payment and cancellation controls cannot run concurrently
  through the normal customer interface.

## Inventory

Adding a listing to a cart does not reserve stock.

Reservation and release are controlled by existing
backend transactions and stock services.

## Payment

Sandbox payments must remain explicitly identified.

Production payment availability requires a real gateway,
verified configuration and end-to-end acceptance testing.

## Remaining Commercial Acceptance Requirements

- Verify listing eligibility and partner activation rules.
- Verify founding partner waiver calculation and expiry.
- Verify commissions and settlement reconciliation.
- Verify stock reservation concurrency and expiry.
- Verify order cancellation and refund accounting.
- Verify shipping, taxation and discount policies.
- Verify checkout behavior on multiple devices.
- Verify production payment integration.