# Multi-Gateway Payment Architecture

## Foundation

The platform defines a common gateway contract for Stripe,
PayTabs, HyperPay and PayPal.

All new gateway foundation providers are disabled.

The existing commerce payment implementation remains
unchanged until an audited integration is completed.

## Monetary integrity

- Integer minor units are used for payment amounts.
- Currency precision is explicit.
- Floating-point arithmetic is avoided.
- Zero and negative payment requests are rejected.
- Refund amounts cannot exceed the remaining captured amount.

## Verification requirements

A capture must be authenticated by a real provider adapter.

The verified amount, currency, precision and reference
must match the server-side expected payment.

A browser redirect or frontend status is not payment proof.

## Idempotency

Payment requests support deterministic fingerprints.

Persistent idempotency storage, unique constraints and
transactional replay handling must be integrated into
the existing payment attempt and ledger services.

A fingerprint alone does not prevent duplicate payments.

## Future integration

- Provider-specific authenticated adapters.
- Signed webhook validation.
- Durable event deduplication.
- Provider reconciliation.
- Atomic payment capture and journal posting.
- Wallet funding and withdrawals.
- Subscription renewals.
- Refund execution.
- Supplier settlements.

The foundation must not be represented as a live payment
gateway or a completed financial posting workflow.