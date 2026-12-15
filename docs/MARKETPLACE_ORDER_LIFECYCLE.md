# KHADRA Marketplace Order Lifecycle

## Commercial Lifecycle

1. Customer selects eligible listings.
2. Customer reviews cart and pricing.
3. Backend creates the order and reserves inventory.
4. Eligible payment gateway captures payment.
5. Seller records shipment dispatch.
6. Delivery is recorded through the existing workflow.
7. Customer may request eligible returns.
8. Seller reviews return requests.
9. Eligible refunds are recorded.
10. Return window expires.
11. Finance reconciles shipment amounts.
12. Settlement and accounting journal are recorded.

## Financial Reconciliation

All amounts are integer minor currency units.

Settlement base = gross - refunds.

Commission = settlement base multiplied by the
recorded commission rate, rounded half up.

Seller net = settlement base - commission.

The following invariant must hold:

Gross = refunds + commission + seller net.

The calculator validates positive gross, non-negative
refunds, refund limits and commission rates between
zero and 10000 basis points.

The calculator preserves the existing rounding rule
while avoiding overflow during commission multiplication.

## Refund Integrity

Each recorded refund must reference the original
payment capture and currency.

Refund quantities must not exceed the original line
quantity, including cumulative refunded quantities.

Order refunds must not exceed the captured amount.

Pending seller returns prevent settlement.

## Founding Partners

The settlement uses the recorded shipment commission
snapshot. It must not recalculate historical commission
using a partner's current policy.

## Frontend Safety

Dispatch and return forms prevent duplicate local
submissions and validate input before sending requests.

Settlement arithmetic is checked before displaying
a reconciliation indicator.

Frontend reconciliation is not an accounting audit
and does not prove that money was transferred.

## Payment Environment

Existing sandbox payment, refund and settlement
restrictions remain enforced.

No production payment provider is introduced.

## Security

Existing authorization, workspace ownership,
transaction locks, idempotency rules and administrative
two-factor authentication remain unchanged.

## Remaining Acceptance Requirements

- Concurrent requests using separate MariaDB connections.
- Full customer and seller browser journey.
- Multi-seller order reconciliation.
- Refund and stock restoration integration.
- Settlement journal reconciliation.
- Payment gateway production integration.
- Shipping and tax policy acceptance.