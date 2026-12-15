# KHADRA Seller Listings and Commission Policies

## Seller Listing Management

Seller listings remain linked to existing eligible
inventory balances and marketplace activities.

The existing backend remains authoritative for
inventory ownership, currency availability, pricing
limits and seller authorization.

Frontend search and status counts apply to the
currently loaded inventory results page.

Saving a listing does not guarantee public visibility.

## Pricing

- Prices are positive integer minor currency units.
- Currency codes are normalized to uppercase.
- Currency availability is validated by the backend.
- No automatic currency conversion is performed.
- No commission is calculated by the frontend.

## Founding Partner Benefit

New benefit activation requires:

1. An active partner.
2. A verified partner.
3. At least one active and verified activity.
4. An approved activity that is not suspended.
5. No previous activation of the founding benefit.

The benefit lasts 90 days.

The starting timestamp is inclusive.
The expiration timestamp is exclusive.

Revocation restores the applicable commission rate
from the revocation timestamp.

The existing commission policy history is preserved.

## Commission Precedence

1. Active founding benefit: zero commission.
2. Explicit custom partner commission.
3. Existing default marketplace commission.

An explicitly configured zero custom commission is
different from a missing custom commission.

## Compatibility

Existing founding benefits are not rewritten.

Existing orders, settlements, financial journals,
inventory reservations and payment records are not
modified by this change.

## Acceptance Requirements

- Test listing creation with an eligible seller.
- Test listing editing and deactivation.
- Test unauthorized inventory balance access.
- Test founding activation with real database records.
- Test commission snapshots and settlement reconciliation.
- Verify Arabic and English browser layouts.
- Verify server-side search requirements for large inventories.