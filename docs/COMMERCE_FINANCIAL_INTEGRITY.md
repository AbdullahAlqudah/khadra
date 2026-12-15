# Commerce Financial Integrity

## Existing commerce systems

The marketplace already implements checkout, stock
reservation, sandbox payments, fulfillment, returns,
refunds, seller settlements and journal posting.

These implementations are retained.

## Integrity rules

CommerceIntegrityRules provides isolated reference
checks for refund limits, settlement arithmetic,
journal balancing and integer overflow.

All amounts use integer minor units.

The settlement formula is a reference contract.
It must be reconciled with actual commission and
refund allocation rules before production integration.

The rules are not yet wired into payment or settlement
mutations.

## Read-only audit

Run:

    php artisan khadra:commerce-integrity

Strict mode:

    php artisan khadra:commerce-integrity --strict

The command checks core table presence, duplicate
public identities and orphan shipment relationships.

It does not repair or delete records.

It does not yet reconcile captured payments,
refund totals or journal balances against stored data.

## Remaining production work

- Database-backed financial reconciliation.
- Actual refund and settlement rule integration.
- Payment provider production configuration.
- Payment webhook replay integration tests.
- Checkout concurrency integration tests.
- End-to-end return and settlement tests.
- Shipping provider integration.
- Browser acceptance testing.