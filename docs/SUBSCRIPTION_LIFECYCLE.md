# KHADRA Subscription Lifecycle

## States

- Pending: requested but not activated.
- Active: activated and within its validity period.
- Expired: validity period has elapsed.
- Cancelled: terminated by the customer.

## Concurrency

Requests, activation, expiration and cancellation serialize
through the owning user record.

## Renewal

An expired subscription can request a new subscription using
the current plan price and feature snapshot.

Renewal creates a pending request. It never fabricates payment
or automatically activates a paid plan.

## Financial reporting

Pending paid requests are reported separately by currency.
Pending request value is not recognized revenue.

## Security

Customer history and renewal are scoped to the authenticated
user. Administrative financial reports require super-admin
authorization and existing two-factor authentication.

## Scheduler

Run khadra:subscriptions-expire every minute through Laravel
Scheduler. Expiration is idempotent.

## Remaining

- Verified payment provider integration.
- Subscription invoices and accounting journal.
- Payment confirmation and reconciliation.
- Atomic feature quota consumption.
- Mount frontend panels in existing routes.
- Full database lifecycle fixtures and browser acceptance tests.

No database migration is required by this batch.